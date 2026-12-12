<?php

namespace App\Http\Controllers;

use App\Support\AreaDirectory;
use App\Support\Catalogue;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class MemberController
{
    public function dashboard(Request $request, string $locale, string $section = 'overview')
    {
        $member = $request->user('member');
        $accountPage = ['saved-services' => 'saved', 'preferences' => 'access_preferences'][$section] ?? $section;
        $languagePath = '/account'.($section === 'overview' ? '' : '/'.$section);
        $data = compact('locale', 'member', 'accountPage', 'languagePath');
        $saved = DB::table('member_saved_services as s')->leftJoin('public_offerings as p', 'p.id', '=', 's.offering_id')
            ->where('s.member_id', $member->id)->select('p.*', 's.offering_id as saved_id', 's.created_at as saved_on');
        $reports = DB::table('corrections as c')->leftJoin('public_offerings as p', 'p.id', '=', 'c.offering_id')
            ->where('c.member_id', $member->id);
        $reviews = DB::table('community_reviews as r')->leftJoin('public_offerings as p', 'p.id', '=', 'r.offering_id')
            ->where('r.member_id', $member->id);

        if ($accountPage === 'overview') {
            $data['counts'] = ['saved' => $saved->count(), 'reviews' => $reviews->count(), 'reports' => $reports->count()];
        }
        if (in_array($accountPage, ['saved', 'overview', 'recommendations', 'access_preferences'], true)) {
            $data['areas'] = $this->areas();
            $data['terms'] = Catalogue::terms();
        }
        if ($accountPage === 'saved') {
            $data['savedCount'] = $saved->count();
            $sort = $request->query('sort');
            if ($sort === 'title') {
                $saved->orderByRaw($locale === 'bn' ? 'COALESCE(p.title_bn, p.title)' : 'p.title');
            } elseif ($sort === 'category') {
                $saved->orderBy('p.category');
            }
            $data['saved'] = $saved->orderByDesc('s.created_at')->orderByDesc('s.offering_id')->simplePaginate(12)->withQueryString();
        }
        if ($accountPage === 'overview') {
            $data['saved'] = $saved->orderByDesc('s.created_at')->orderByDesc('s.offering_id')->limit(3)->get();
        }
        if (in_array($accountPage, ['overview', 'recommendations'], true)) {
            $data['recommendations'] = $this->recommendations($member, $data['areas'], $accountPage === 'overview' ? 2 : 12);
        }
        if (isset($data['saved']) || isset($data['recommendations'])) {
            $savedItems = $data['saved'] ?? collect();
            if ($accountPage === 'saved') {
                $savedItems = $savedItems->getCollection();
            }
            $ids = $savedItems->merge($data['recommendations'] ?? [])->pluck('id')->filter()->unique()->all();
            $data['memberSavedIds'] = DB::table('member_saved_services')->where('member_id', $member->id)
                ->whereIn('offering_id', $ids)->pluck('offering_id')->map(fn ($id) => (int) $id)->all();
            $data['confirmed'] = DB::table('findings as f')->join('public_offerings as p', function ($join) {
                $join->on('p.id', '=', 'f.offering_id')->on('p.assessment_id', '=', 'f.assessment_id');
            })->whereIn('p.id', $ids)->where('f.state', 'available')->get(['f.offering_id', 'f.feature'])->groupBy('offering_id');
        }
        if ($accountPage === 'reviews') {
            $data['reviews'] = $reviews->orderByDesc('r.updated_at')->orderByDesc('r.id')
                ->select('r.*', 'p.title', 'p.title_bn', 'p.provider', 'p.provider_bn', 'p.branch', 'p.branch_bn')->simplePaginate(12);
        }
        if ($accountPage === 'reports') {
            $data['reports'] = $reports->orderByDesc('c.id')->select('c.id', 'c.offering_id', 'c.report', 'c.closed_at', 'c.created_at', 'c.updated_at', 'p.title', 'p.title_bn')->simplePaginate(12);
        }
        return view('accounts.dashboard', $data);
    }

    public function report(Request $request, string $locale, int $id)
    {
        $entry = DB::table('corrections as c')->leftJoin('public_offerings as p', 'p.id', '=', 'c.offering_id')
            ->where('c.member_id', $request->user('member')->id)->where('c.id', $id)
            ->select('c.id', 'c.offering_id', 'c.report', 'c.closed_at', 'c.created_at', 'c.updated_at', 'p.title', 'p.title_bn')->first();
        abort_unless($entry, 404);
        return view('accounts.dashboard', [
            'locale' => $locale, 'member' => $request->user('member'), 'accountPage' => 'reports', 'entry' => $entry,
            'languagePath' => '/account/reports/'.$id,
        ]);
    }

    public function removeReview(Request $request, string $locale, int $id)
    {
        abort_unless(DB::table('community_reviews')->where('id', $id)->where('member_id', $request->user('member')->id)->delete(), 404);
        return redirect("/{$locale}/account/reviews")->with('status', trans('accounts.review_removed', [], $locale));
    }

    private function recommendations($member, AreaDirectory $areas, int $limit)
    {
        $features = $member->access_features ?: [];
        if (!$member->preferred_area && !$features) {
            return collect();
        }
        $query = DB::table('public_offerings as p')->select('p.*');
        if ($member->preferred_area) {
            $query->whereIn('p.area', $areas->publishedNames($member->preferred_area));
        }
        if ($features) {
            $matches = DB::table('findings as f')->whereColumn('f.assessment_id', 'p.assessment_id')
                ->whereColumn('f.offering_id', 'p.id')->whereIn('f.feature', $features)->where('f.state', 'available');
            $query->selectSub((clone $matches)->selectRaw('COUNT(*)'), 'matched_features')
                ->whereExists($matches->selectRaw('1'))->orderByDesc('matched_features');
        }
        return $query->orderBy('p.is_example')->orderByDesc('p.half_stars')->orderBy('p.id')->limit($limit)->get();
    }

    public function preferences(Request $request, string $locale)
    {
        $terms = Catalogue::terms();
        $areas = $this->areas();
        $knownAreas = array_merge(...array_map(fn ($group) => array_column($group['areas'], 1), $areas->groups));
        $data = $request->validate([
            'clear' => 'sometimes|accepted',
            'area' => ['nullable', 'string', Rule::in($knownAreas)],
            'features' => 'nullable|array|max:20',
            'features.*' => ['required', 'string', 'distinct', Rule::in(array_keys($terms['features']))],
        ], ['area.*' => trans('accounts.invalid_area', [], $locale), 'features.*' => trans('accounts.invalid_features', [], $locale)]);
        if ($request->input('clear') === '1') {
            $data = [];
        }
        $request->user('member')->update([
            'preferred_area' => $data['area'] ?? null,
            'access_features' => $data['features'] ?? [],
        ]);
        return redirect("/{$locale}/account/preferences")->with('status', trans('accounts.preferences_saved', [], $locale));
    }

    public function save(Request $request, string $locale, int $id)
    {
        abort_unless(DB::table('public_offerings')->where('id', $id)->exists(), 404);
        DB::table('member_saved_services')->upsert([
            'member_id' => $request->user('member')->id, 'offering_id' => $id, 'created_at' => now(),
        ], ['member_id', 'offering_id'], ['offering_id']);
        return redirect($this->savedReturn($request, $locale, $id))->with('saved_service', true);
    }

    public function unsave(Request $request, string $locale, int $id)
    {
        DB::table('member_saved_services')->where('member_id', $request->user('member')->id)->where('offering_id', $id)->delete();
        return redirect($this->savedReturn($request, $locale, $id))->with('saved_service', false);
    }

    private function savedReturn(Request $request, string $locale, int $id): string
    {
        $target = match ($request->input('from')) {
            'account' => '/account/saved-services',
            'overview' => '/account#recommendations',
            'recommendations' => '/account/recommendations',
            'directory' => '',
            default => "/services/{$id}#save-service",
        };
        if ($target === '') {
            $page = max(1, $request->integer('page', 1));
            $sort = $request->input('sort');
            $query = array_filter(['page' => $page > 1 ? $page : null,
                'sort' => in_array($sort, ['rating', 'verified', 'title'], true) ? $sort : null]);
            $target = ($query ? '?'.http_build_query($query) : '').'#services';
        }
        return "/{$locale}{$target}";
    }

    public function review(Request $request, string $locale, int $id)
    {
        $member = $request->user('member');
        abort_unless($member->hasVerifiedEmail(), 403);
        abort_unless(DB::table('public_offerings')->where('id', $id)->where('is_example', false)->exists(), 404);
        $data = $request->validate([
            'rating' => 'required|integer|between:1,5',
            'body' => 'required|string|min:10|max:1500',
            'experience' => 'accepted',
        ], [
            'rating.*' => trans('accounts.invalid_rating', [], $locale),
            'body.*' => trans('accounts.invalid_review', [], $locale),
            'experience.*' => trans('accounts.confirm_experience', [], $locale),
        ]);
        $now = now();
        DB::table('community_reviews')->upsert([
            'member_id' => $member->id, 'offering_id' => $id, 'rating' => $data['rating'], 'body' => $data['body'],
            'status' => 'pending', 'revision' => (string) Str::uuid(), 'created_at' => $now, 'updated_at' => $now,
        ], ['member_id', 'offering_id'], ['rating', 'body', 'status', 'revision', 'updated_at']);
        return redirect("/{$locale}/services/{$id}#community-reviews")->with('review_submitted', true);
    }

    public function delete(Request $request, string $locale)
    {
        $copy = trans('accounts', [], $locale);
        $passwordMessage = $copy['bad_password'];
        $request->validate(['password' => AccountAuthController::currentPasswordRules($copy)], ['password.*' => $passwordMessage]);
        $member = $request->user('member');
        DB::transaction(function () use ($member, $passwordMessage) {
            $current = $member->newQuery()->lockForUpdate()->findOrFail($member->id);
            if ($current->getAuthPassword() !== $member->getAuthPassword()) {
                throw ValidationException::withMessages(['password' => $passwordMessage]);
            }
            Password::broker('members')->deleteToken($current);
            DB::table('corrections')->where('member_id', $current->id)->update(['reply_contact' => null]);
            $current->delete();
        });
        return app(AccountAuthController::class)->signOut($request, $locale)->with('account_deleted', true);
    }

    private function areas(): AreaDirectory
    {
        return new AreaDirectory(DB::table('public_offerings')->distinct()->orderBy('area')->pluck('area'));
    }
}
