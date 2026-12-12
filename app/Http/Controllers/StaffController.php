<?php

namespace App\Http\Controllers;

use App\Support\Catalogue;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StaffController
{
    private const FORMS = [
        'organizations' => ['name', 'name_bn'],
        'places' => ['organization_id', 'name', 'name_bn', 'area', 'address', 'address_bn', 'landmark', 'landmark_bn', 'entrance', 'entrance_bn', 'map_query', 'map_embed', 'consent'],
        'services' => ['organization_id', 'title', 'title_bn', 'category', 'subcategory', 'details', 'details_bn', 'activities', 'activities_bn', 'preparation', 'preparation_bn'],
        'offerings' => ['place_id', 'service_id', 'hours', 'contact', 'fee', 'booking', 'eligibility', 'min_age', 'max_age', 'active'],
    ];

    public function login(Request $request)
    {
        $credentials = $request->validate(['email' => 'required|email', 'password' => 'required|string|max:1024']);
        if (!Auth::attempt($credentials)) {
            throw ValidationException::withMessages(['email' => 'The email or password is incorrect.']);
        }
        Auth::guard('member')->logout();
        $request->session()->forget('member_password');
        $request->session()->regenerate();
        return redirect('/staff');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/staff/login');
    }

    public function dashboard()
    {
        $counts = [];
        foreach (array_keys(self::FORMS) as $table) {
            $counts[$table] = DB::table($table)->count();
        }
        $corrections = DB::table('corrections')->whereNull('closed_at')->orderBy('id')->limit(50)->get();
        return view('staff.dashboard', compact('counts', 'corrections'));
    }

    public function form(Request $request, string $table)
    {
        abort_unless(isset(self::FORMS[$table]), 404);
        $id = $request->integer('edit');
        $record = $id ? DB::table($table)->find($id) : null;
        abort_if($id && !$record, 404);
        return view('staff.catalogue', [
            'table' => $table, 'fields' => self::FORMS[$table], 'record' => $record,
            'rows' => DB::table($table)->orderByDesc('id')->simplePaginate(25),
            'terms' => Catalogue::terms(),
        ]);
    }

    public function save(Request $request, string $table)
    {
        abort_unless(isset(self::FORMS[$table]), 404);
        $terms = Catalogue::terms();
        $rules = [
            'id' => ['nullable', 'integer', Rule::exists($table, 'id')],
            'name' => 'required|string|max:200', 'name_bn' => 'nullable|string|max:200',
            'organization_id' => 'required|integer|exists:organizations,id',
            'place_id' => 'required|integer|exists:places,id', 'service_id' => 'required|integer|exists:services,id',
            'area' => 'required|string|max:160', 'address' => 'required|string|max:400',
            'landmark' => 'nullable|string|max:400', 'entrance' => 'nullable|string|max:400',
            'address_bn' => 'nullable|string|max:400', 'landmark_bn' => 'nullable|string|max:400', 'entrance_bn' => 'nullable|string|max:400',
            'map_query' => 'nullable|string|max:400',
            'map_embed' => ['nullable', 'url', 'max:2048', 'regex:~^https://www\.google\.com/maps/embed\?pb=[^#\s]+$~'], 'consent' => 'required|boolean',
            'title' => 'required|string|max:200', 'title_bn' => 'nullable|string|max:200',
            'category' => ['required', Rule::in(array_keys($terms['categories']))],
            'subcategory' => ['nullable', Rule::in(array_keys($terms['entertainment'])), 'prohibited_unless:category,entertainment'],
            'details' => 'required|string|max:8000', 'details_bn' => 'nullable|string|max:8000',
            'activities' => 'nullable|string|max:4000', 'activities_bn' => 'nullable|string|max:4000',
            'preparation' => 'nullable|string|max:4000', 'preparation_bn' => 'nullable|string|max:4000',
            'hours' => 'required|string|max:200', 'contact' => 'required|string|max:200',
            'fee' => 'nullable|string|max:160', 'booking' => 'nullable|string|max:3000',
            'eligibility' => 'nullable|string|max:3000', 'active' => 'required|boolean',
            'min_age' => 'nullable|integer|between:0,120', 'max_age' => 'nullable|integer|between:0,120',
        ];
        $data = $request->validate(array_intersect_key($rules, array_flip([...self::FORMS[$table], 'id'])));
        $id = $data['id'] ?? null;
        unset($data['id']);

        DB::transaction(function () use ($table, $id, $data, $request) {
            $current = $id ? DB::table($table)->lockForUpdate()->find($id) : null;
            if ($current && $table === 'places' && (!$data['consent'] || $current->address !== $data['address'] || $current->entrance !== ($data['entrance'] ?? null))) {
                DB::table('approved_assessments')->where('place_id', $id)->delete();
            }
            if ($table === 'offerings') {
                $ages = array_replace(['min_age' => $current?->min_age, 'max_age' => $current?->max_age], $data);
                if ($ages['min_age'] !== null && $ages['max_age'] !== null && $ages['min_age'] > $ages['max_age']) {
                    throw ValidationException::withMessages(['max_age' => 'Maximum age must be at least the minimum age.']);
                }
                $place = DB::table('places')->find($data['place_id']);
                $service = DB::table('services')->find($data['service_id']);
                if (!$place || !$service || $place->organization_id !== $service->organization_id) {
                    throw ValidationException::withMessages(['place_id' => 'Choose a service and place belonging to the same organization.']);
                }
                if ($current && ($current->place_id != $data['place_id'] || $current->service_id != $data['service_id'])) {
                    throw ValidationException::withMessages(['place_id' => 'Create a new offering when the service or branch changes.']);
                }
                $duplicate = DB::table('offerings')->where('place_id', $data['place_id'])->where('service_id', $data['service_id']);
                if ($id) {
                    $duplicate->where('id', '!=', $id);
                }
                if ($duplicate->exists()) {
                    throw ValidationException::withMessages(['place_id' => 'This service already has an offering at the selected place.']);
                }
                $data['organization_id'] = $place->organization_id;
            }
            if ($current && isset($data['organization_id']) && $data['organization_id'] != $current->organization_id) {
                throw ValidationException::withMessages(['organization_id' => 'Create a new record when the organization changes.']);
            }
            if ($current) {
                DB::table($table)->where('id', $id)->update($data);
            } else {
                $id = DB::table($table)->insertGetId($data);
            }
            $this->log($request, $current ? 'edit' : 'add', $table, $id);
        });
        return redirect('/staff/catalogue/'.$table)->with('status', 'Record saved.');
    }

    public function archive(Request $request, string $table, int $id)
    {
        abort_unless(in_array($table, ['organizations', 'places', 'services'], true), 404);
        DB::transaction(function () use ($request, $table, $id) {
            abort_unless(DB::table($table)->where('id', $id)->update(['archived_at' => now()]), 404);
            $this->log($request, 'archive', $table, $id);
        });
        return redirect('/staff/catalogue/'.$table)->with('status', 'Record archived.');
    }

    public function auditForm(Request $request)
    {
        $this->reviewer($request);
        $placeId = $request->integer('place');
        $places = DB::table('places')->whereNull('archived_at')->orderBy('name')->get();
        $offerings = DB::table('offerings as o')->join('services as s', 's.id', '=', 'o.service_id')
            ->where('o.place_id', $placeId)->select('o.id', 's.title')->get();
        return view('staff.audit', [
            'places' => $places, 'placeId' => $placeId, 'offerings' => $offerings, 'features' => Catalogue::terms()['features'],
            'sources' => DB::table('evidence')->where('place_id', $placeId)->where('publication', 'allowed')->orderByDesc('id')->get(['id', 'reviewed_at']),
            'previous' => DB::table('approved_assessments')->where('place_id', $placeId)->value('assessment_id'),
            'history' => DB::table('assessments')->where('place_id', $placeId)->orderByDesc('id')->limit(25)->get(),
        ]);
    }

    public function approve(Request $request)
    {
        $this->reviewer($request);
        $data = $request->validate([
            'place' => 'required|integer|exists:places,id', 'previous' => 'nullable|integer',
            'method' => 'required|in:form,visit', 'assessed' => 'required|date_format:Y-m-d|before_or_equal:today',
            'expires' => 'required|date_format:Y-m-d|after_or_equal:assessed',
            'half_stars' => 'nullable|integer|between:6,10', 'rationale' => 'required|string|max:5000',
            'rubric_version' => 'required|string|max:100', 'evidence_id' => 'nullable|integer|exists:evidence,id',
            'findings' => 'array', 'findings.*' => 'array',
            'findings.*.*.state' => 'nullable|in:available,unavailable,conditional,unknown,na',
            'findings.*.*.note' => 'nullable|string|max:500',
        ]);
        $features = Catalogue::terms()['features'];
        DB::transaction(function () use ($request, $data, $features) {
            $place = DB::table('places')->lockForUpdate()->find($data['place']);
            if (!$place || !$place->consent || $place->archived_at) {
                throw ValidationException::withMessages(['place' => 'An active place with publication permission is required.']);
            }
            $previous = DB::table('approved_assessments')->where('place_id', $place->id)->value('assessment_id');
            if ((int) $previous !== (int) ($data['previous'] ?? 0)) {
                throw ValidationException::withMessages(['place' => 'A newer assessment is available. Reload this page to review it.']);
            }
            if (!empty($data['evidence_id'])) {
                $source = DB::table('evidence')->lockForUpdate()->find($data['evidence_id']);
                if (!$source || $source->place_id != $place->id || $source->publication !== 'allowed') {
                    throw ValidationException::withMessages(['evidence_id' => 'Select evidence cleared for publication at this place.']);
                }
            }
            $assessment = DB::table('assessments')->insertGetId([
                'place_id' => $place->id, 'method' => $data['method'], 'assessed' => $data['assessed'],
                'expires' => $data['expires'], 'half_stars' => $data['half_stars'] ?? null,
                'reviewer' => $request->user()->name, 'rationale' => $data['rationale'], 'rubric_version' => $data['rubric_version'],
            ]);
            if (!empty($data['evidence_id'])) {
                DB::table('assessment_sources')->insert(['assessment_id' => $assessment, 'evidence_id' => $data['evidence_id']]);
            }
            $offeringIds = DB::table('offerings')->where('place_id', $place->id)->pluck('id')->map(fn ($id) => (int) $id)->all();
            foreach ($data['findings'] ?? [] as $offering => $findings) {
                abort_unless(in_array((int) $offering, $offeringIds, true), 422);
                foreach ($findings as $feature => $finding) {
                    abort_unless(isset($features[$feature]), 422);
                    if (empty($finding['state'])) {
                        continue;
                    }
                    if (in_array($finding['state'], ['conditional', 'na'], true) && empty($finding['note'])) {
                        throw ValidationException::withMessages(['findings' => 'Explain every conditional or non-applicable feature.']);
                    }
                    DB::table('findings')->insert([
                        'assessment_id' => $assessment, 'place_id' => $place->id, 'offering_id' => $offering,
                        'feature' => $feature, 'state' => $finding['state'], 'note' => $finding['note'] ?? '',
                    ]);
                }
            }
            DB::table('approved_assessments')->updateOrInsert(['place_id' => $place->id], ['assessment_id' => $assessment]);
            $this->log($request, 'approve', 'assessment', $assessment);
        });
        return redirect('/staff/audit?place='.$data['place'])->with('status', 'Assessment approved.');
    }

    public function suspend(Request $request, int $place)
    {
        $this->reviewer($request);
        DB::transaction(function () use ($request, $place) {
            abort_unless(DB::table('places')->lockForUpdate()->find($place), 404);
            DB::table('approved_assessments')->where('place_id', $place)->delete();
            $this->log($request, 'suspend', 'places', $place);
        });
        return redirect('/staff/audit?place='.$place)->with('status', 'Current assessment suspended.');
    }

    public function reviewQueue(Request $request)
    {
        $this->reviewer($request);
        $reviews = DB::table('community_reviews as r')->join('public_offerings as p', 'p.id', '=', 'r.offering_id')
            ->where('p.is_example', false)->whereIn('r.status', ['pending', 'published'])
            ->orderByRaw("CASE WHEN r.status = 'pending' THEN 0 ELSE 1 END")->orderBy('r.updated_at')->orderBy('r.id')
            ->select('r.*', 'p.title')->simplePaginate(25);

        return view('staff.reviews', compact('reviews'));
    }

    public function moderateReview(Request $request, int $id)
    {
        $this->reviewer($request);
        $data = $request->validate(['status' => ['required', Rule::in(['published', 'declined'])], 'revision' => 'required|uuid']);
        $changed = DB::transaction(function () use ($request, $data, $id) {
            $entry = DB::table('community_reviews')->lockForUpdate()->find($id);
            if (!$entry || $entry->revision !== $data['revision'] || $entry->status === $data['status'] || $entry->status === 'declined'
                || !DB::table('public_offerings')->where('id', $entry->offering_id)->where('is_example', false)->exists()) {
                return false;
            }
            DB::table('community_reviews')->where('id', $id)->update(['status' => $data['status'], 'updated_at' => now()]);
            $this->log($request, $data['status'], 'community_review', $id);
            return true;
        });
        return redirect('/staff/reviews')->with('status', $changed ? 'Review status updated.' : 'The review changed. Check the latest version.');
    }

    public function closeCorrection(Request $request, int $id)
    {
        DB::transaction(function () use ($request, $id) {
            abort_unless(DB::table('corrections')->where('id', $id)->whereNull('closed_at')->update(['closed_at' => now()]), 404);
            $this->log($request, 'close', 'correction', $id);
        });
        return redirect('/staff')->with('status', 'Correction closed.');
    }

    private function reviewer(Request $request): void
    {
        abort_unless(in_array($request->user()->role, ['reviewer', 'admin'], true), 403);
    }

    private function log(Request $request, string $action, string $type, int $id): void
    {
        DB::table('staff_events')->insert([
            'user_id' => $request->user()->id, 'action' => $action, 'record_type' => $type,
            'record_id' => $id, 'created_at' => now(),
        ]);
    }
}
