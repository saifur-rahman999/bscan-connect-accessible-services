<?php
use Illuminate\Http\Request;
use App\Support\AreaDirectory;
use App\Support\Catalogue;
use App\Support\GuidedSearch;
use App\Support\SearchText;
use App\Http\Middleware\PrivateResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;

Route::redirect('/', '/bn/home');
Route::prefix('{locale}')->where(['locale' => 'en|bn'])->group(function () {
    Route::get('/home', function (Request $request, string $locale) {
        $request->session()->forget('filters');
        return redirect('/'.$locale)->header('Cache-Control', 'private, no-store');
    });

    Route::match(['get', 'post'], '/guided-search', function (Request $request, string $locale) {
        $terms = Catalogue::terms();
        $topics = GuidedSearch::topics();
        $areas = new AreaDirectory(DB::table('public_offerings')->distinct()->orderBy('area')->pluck('area'));
        $proposal = null;
        $invalidDescription = false;
        if ($request->isMethod('post')) {
            // The sentence may contain a child's personal details. Keep it out of session and error flashes.
            $description = $request->input('description');
            $invalidDescription = !is_string($description) || trim($description) === '' || mb_strlen($description) > 400;
            if (!$invalidDescription) {
                $proposal = GuidedSearch::interpret($description, $areas, $terms);
            }
        } elseif ($request->old('guided') === '1') {
            $age = $request->old('age');
            $proposal = [
                'category' => $request->old('category'), 'subcategory' => $request->old('subcategory'), 'topic' => $request->old('topic'),
                'area' => $request->old('area'), 'age' => is_scalar($age) ? $age : null, 'features' => [],
            ];
        }
        return response()->view('guided-search', compact('locale', 'terms', 'topics', 'areas', 'proposal', 'invalidDescription'), $invalidDescription ? 422 : 200)
            ->header('Cache-Control', 'private, no-store');
    });

    Route::post('/search', function (Request $request, string $locale) {
        $terms = Catalogue::terms();
        $age = $request->input('age');
        if (is_string($age)) {
            $age = SearchText::westernDigits($age);
            $request->merge(['age' => ctype_digit($age) && strlen($age) <= 3 ? (int) $age : $age]);
        }
        $guided = $request->input('guided') === '1';
        $category = $request->input('category');
        if (is_string($category) && str_starts_with($category, 'entertainment:')) {
            $request->merge(['category' => 'entertainment', 'subcategory' => substr($category, strlen('entertainment:'))]);
        }
        $ageMessage = $locale === 'bn' ? 'বয়স পূর্ণ বছরে লিখুন, ০ থেকে ১২০।' : 'Enter an age from 0 to 120 in whole years.';
        $filters = $request->validate([
            'category'=>[$guided ? 'required' : 'nullable', Rule::in(array_keys($terms['categories']))],
            'subcategory'=>['nullable', Rule::in(array_keys($terms['entertainment']))],
            'topic' => ['nullable', Rule::in(array_keys(GuidedSearch::topics()))],
            'area'=>'nullable|string|max:160', 'query'=>'nullable|string|max:160',
            'required'=>'array|max:20', 'preferred'=>'array|max:20',
            'priority' => 'array:'.implode(',', array_keys($terms['features'])),
            'priority.*' => ['required', Rule::in(['any', 'preferred', 'required'])],
            'use_access_checklist' => 'sometimes|accepted',
            'access_features' => 'array|max:20',
            'access_features.*' => ['string', 'distinct', Rule::in(array_keys($terms['features']))],
            'require_all_access' => 'sometimes|accepted',
            'needs' => 'array|max:10',
            'needs.*' => ['string', 'distinct', Rule::in(array_keys($terms['access_needs']))],
            'min_score' => 'nullable|integer|between:6,10',
            'age' => 'nullable|integer|between:0,120',
            'preferred.*'=>['string','distinct', Rule::in(array_keys($terms['features']))],
            'required.*'=>['string','distinct', Rule::in(array_keys($terms['features']))]
        ], ['age.integer' => $ageMessage, 'age.between' => $ageMessage,
            'category.required' => $locale === 'bn' ? 'সেবার ধরন বেছে নিন।' : 'Choose a service category.']);
        if (isset($filters['use_access_checklist'])) {
            $required = isset($filters['require_all_access']);
            $features = $filters['access_features'] ?? [];
            $filters['required'] = $required ? $features : [];
            $filters['preferred'] = $required ? [] : $features;
        } elseif (isset($filters['priority'])) {
            $filters['required'] = array_keys($filters['priority'], 'required', true);
            $filters['preferred'] = array_keys($filters['priority'], 'preferred', true);
        }
        unset($filters['priority'], $filters['use_access_checklist'], $filters['require_all_access'], $filters['access_features']);
        if (isset($filters['preferred'])) {
            $filters['preferred'] = array_values(array_diff($filters['preferred'], $filters['required'] ?? []));
        }
        if (filled($filters['category'] ?? null) && $filters['category'] !== 'entertainment') {
            unset($filters['subcategory']);
        }
        if (($filters['category'] ?? null) !== 'training') {
            unset($filters['topic']);
        }
        $request->session()->put('filters',$filters);
        return redirect('/'.$locale);
    });
    Route::post('/category', function (Request $request, string $locale) {
        $data = $request->validate([
            'category' => ['required', Rule::in(array_keys(Catalogue::terms()['categories']))],
            'subcategory' => ['nullable', 'prohibited_unless:category,entertainment', Rule::in(array_keys(Catalogue::terms()['entertainment']))],
        ]);
        $filters = $request->session()->get('filters', []);
        unset($filters['subcategory'], $filters['topic']);
        $request->session()->put('filters', array_replace($filters, $data));
        return redirect('/'.$locale.'#services');
    });
    Route::post('/clear', function (Request $request, string $locale) {
        $request->session()->forget('filters');
        return redirect('/'.$locale);
    });
    Route::get('/', function (Request $request, string $locale) {
        $terms=Catalogue::terms();
        $topics = GuidedSearch::topics();
        $filters=$request->session()->get('filters',[]);
        $areas = new AreaDirectory(DB::table('public_offerings')->distinct()->orderBy('area')->pluck('area'));
        $query = DB::table('public_offerings as p')->select('p.*');
        if (filled($filters['age'] ?? null)) {
            $age = (int) $filters['age'];
            $query->join('offerings as o', 'o.id', '=', 'p.id')->addSelect('o.min_age', 'o.max_age')
                ->where(fn ($bounds) => $bounds->whereNull('o.min_age')->orWhere('o.min_age', '<=', $age))
                ->where(fn ($bounds) => $bounds->whereNull('o.max_age')->orWhere('o.max_age', '>=', $age))
                ->orderByRaw('CASE WHEN o.min_age IS NULL AND o.max_age IS NULL THEN 1 ELSE 0 END');
        }
        if (!empty($filters['min_score'])) {
            $query->where('p.half_stars', '>=', $filters['min_score']);
        }
        $suggested = [];
        foreach ($filters['needs'] ?? [] as $need) {
            $suggested = array_unique([...$suggested, ...$terms['access_needs'][$need]['features']]);
        }
        if (!empty($filters['query'])) {
            $term = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $filters['query']).'%';
            $query->where(function ($query) use ($term) {
                foreach (['title', 'title_bn', 'provider', 'provider_bn', 'branch', 'branch_bn'] as $column) {
                    $query->orWhereRaw("{$column} LIKE ? ESCAPE '!'", [$term]);
                }
            });
        }
        if (isset($topics[$filters['topic'] ?? ''])) {
            $keywords = $topics[$filters['topic']]['search'];
            $query->where(function ($query) use ($keywords) {
                foreach ($keywords as $keyword) {
                    foreach (['title', 'title_bn', 'details', 'details_bn'] as $column) {
                        $query->orWhereRaw("LOWER(p.{$column}) LIKE ?", ['%'.mb_strtolower($keyword).'%']);
                    }
                }
            });
        }
        if (!empty($filters['preferred'])) {
            $query->selectSub(DB::table('findings as f')->selectRaw('COUNT(*)')
                ->whereColumn('f.assessment_id', 'p.assessment_id')->whereColumn('f.offering_id', 'p.id')
                ->whereIn('f.feature', $filters['preferred'])->where('f.state', 'available'), 'preferences_matched')
                ->orderByDesc('preferences_matched');
        }
        if (filled($filters['area'] ?? null)) {
            $filters['area'] = $areas->canonical($filters['area']);
            $query->whereIn('p.area', $areas->publishedNames($filters['area']));
        }
        foreach (['category','subcategory'] as $key) {
            if (!empty($filters[$key])) $query->where($key,$filters[$key]);
        }
        foreach ($filters['required'] ?? [] as $feature) {
            $query->whereExists(fn($q)=>$q->selectRaw('1')->from('findings as f')
                ->whereColumn('f.assessment_id','p.assessment_id')->whereColumn('f.offering_id','p.id')
                ->where('f.feature',$feature)->where('f.state','available'));
        }
        $results = $query->orderByDesc('p.half_stars')->orderBy('p.id')->paginate(20);
        $confirmed = DB::table('findings as f')
            ->join('public_offerings as current', function ($join) {
                $join->on('current.id', '=', 'f.offering_id')
                    ->on('current.assessment_id', '=', 'f.assessment_id');
            })
            ->whereIn('f.offering_id', $results->getCollection()->pluck('id'))
            ->where('f.state', 'available')
            ->get(['f.offering_id', 'f.feature'])
            ->groupBy('offering_id');

        return response()->view('directory', compact('terms', 'topics', 'filters', 'areas', 'results', 'locale', 'suggested', 'confirmed'))
            ->header('Cache-Control', 'private, no-store');
    });
    Route::get('/services/{id}', function (Request $request, string $locale, int $id) {
        $item = DB::table('public_offerings as p')->join('offerings as o', 'o.id', '=', 'p.id')
            ->join('places as location', 'location.id', '=', 'o.place_id')
            ->join('services as service', 'service.id', '=', 'o.service_id')
            ->where('p.id', $id)->select('p.*', 'o.place_id', 'o.organization_id', 'o.min_age', 'o.max_age',
                'location.address_bn', 'location.landmark_bn', 'location.entrance_bn',
                'service.activities', 'service.activities_bn', 'service.preparation', 'service.preparation_bn')->first();
        abort_unless($item, 404);
        $features=$item->assessment_id ? DB::table('findings')->where('assessment_id',$item->assessment_id)->where('offering_id',$id)->get() : [];
        return response()->view('detail',['terms'=>Catalogue::terms(),'item'=>$item,'detailId'=>$id,'showMap'=>$request->boolean('map'),'features'=>$features,'locale'=>$locale])->header('Cache-Control','private, no-store');
    })->whereNumber('id');
    Route::get('/directory/{type}/{id}', function (string $locale, string $type, int $id) {
        $column = $type === 'place' ? 'o.place_id' : 'o.organization_id';
        $list = DB::table('public_offerings as p')->join('offerings as o', 'o.id', '=', 'p.id')
            ->where($column, $id)->select('p.*')->orderBy('p.area')->orderBy('p.branch')->orderBy('p.title')->simplePaginate(20);
        abort_if($list->isEmpty(), 404);
        $entry = $list->first();
        $title = $type === 'place'
            ? ($locale === 'bn' ? ($entry->branch_bn ?? $entry->branch) : $entry->branch)
            : ($locale === 'bn' ? ($entry->provider_bn ?? $entry->provider) : $entry->provider);
        return response()->view('profile', [
            'title' => $title, 'list' => $list, 'terms' => Catalogue::terms(), 'locale' => $locale, 'languagePath' => '/directory/'.$type.'/'.$id,
        ])->header('Cache-Control', 'private, no-store');
    })->whereIn('type', ['place', 'organization'])->whereNumber('id');
    Route::post('/services/{id}/correction', function (Request $request, string $locale, int $id) {
        abort_unless(DB::table('public_offerings')->where('id', $id)->exists(), 404);
        $data = $request->validate(['report' => 'required|string|max:2000', 'reply_contact' => 'nullable|string|max:200']);
        $contact = empty($data['reply_contact']) ? null : Illuminate\Support\Facades\Crypt::encryptString($data['reply_contact']);
        DB::table('corrections')->insert([
            'offering_id' => $id, 'report' => $data['report'], 'reply_contact' => $contact,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        return redirect('/'.$locale.'/services/'.$id)->with('corrected', true);
    })->whereNumber('id')->middleware('throttle:5,10');
});

Route::get('/staff/login', fn () => view('staff.login'))->middleware(PrivateResponse::class)->name('login');
Route::post('/staff/login', [App\Http\Controllers\StaffController::class, 'login'])->middleware('throttle:8,1');
Route::prefix('staff')->middleware([PrivateResponse::class, 'auth'])->controller(App\Http\Controllers\StaffController::class)->group(function () {
    Route::get('/', 'dashboard');
    Route::post('/logout', 'logout');
    Route::get('/catalogue/{table}', 'form');
    Route::post('/catalogue/{table}', 'save');
    Route::post('/catalogue/{table}/{id}/archive', 'archive')->whereNumber('id');
    Route::get('/audit', 'auditForm');
    Route::post('/audit', 'approve');
    Route::post('/audit/{place}/suspend', 'suspend')->whereNumber('place');
    Route::post('/corrections/{id}/close', 'closeCorrection')->whereNumber('id');
});

Route::prefix('staff/evidence')->middleware([PrivateResponse::class, 'auth'])->controller(App\Http\Controllers\EvidenceController::class)->group(function () {
    Route::get('/', 'index');
    Route::post('/', 'import')->middleware('throttle:12,1');
    Route::post('/{id}', 'review')->whereNumber('id');
});
