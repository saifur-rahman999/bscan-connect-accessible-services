<?php

namespace App\Http\Controllers;

use App\Support\Catalogue;
use App\Support\ProviderForm;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EvidenceController
{
    public function index(Request $request)
    {
        $this->authorizeReviewer($request);
        $response = $request->integer('response');
        $record = $response ? DB::table('evidence')->find($response) : null;
        $payload = $record ? json_decode(Crypt::decryptString($record->payload), true, flags: JSON_THROW_ON_ERROR) : [];
        $privateAnswers = ProviderForm::rows($payload);
        $summary = $record ? ProviderForm::summarize($payload) : null;
        $terms = Catalogue::terms();
        $rows = DB::table('evidence')->select('id', 'place_id', 'publication', 'reviewed_at')->orderByDesc('id')->simplePaginate(25);
        $places = DB::table('places')->whereNull('archived_at')->orderBy('name')->get();
        return response()->view('staff.evidence', compact('record', 'privateAnswers', 'rows', 'places', 'summary', 'terms'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function import(Request $request)
    {
        $this->authorizeReviewer($request);
        $data = $request->validate(['csv' => 'required|file|max:2048']);
        $path = $data['csv']->getRealPath();
        $stream = fopen($path, 'rb');
        if (!$stream) {
            throw ValidationException::withMessages(['csv' => 'The uploaded file could not be read.']);
        }
        $batch = [];
        try {
            $header = fgetcsv($stream, escape: '');
            if (is_array($header) && is_string($header[0])) {
                $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
            }
            if (!$header || in_array('', $header, true) || in_array(null, $header, true)
                || count($header) > 350
                || !mb_check_encoding($header, 'UTF-8')) {
                throw ValidationException::withMessages(['csv' => 'Use a UTF-8 CSV with non-empty column headers.']);
            }
            while (($values = fgetcsv($stream, escape: '')) !== false) {
                if ($values === [null]) {
                    continue;
                }
                if (count($values) !== count($header) || !mb_check_encoding($values, 'UTF-8') || count($batch) >= 500) {
                    throw ValidationException::withMessages(['csv' => 'Check encoding and column counts, and upload batches of at most 500 responses.']);
                }
                $batch[] = array_map(
                    fn ($question, $answer) => ['question' => $question, 'answer' => $answer],
                    $header,
                    $values,
                );
            }
        } finally {
            fclose($stream);
        }
        if (!$batch) {
            throw ValidationException::withMessages(['csv' => 'This CSV has no response rows.']);
        }

        $created = DB::transaction(function () use ($batch) {
            $created = 0;
            foreach ($batch as $row) {
                $columns = array_column($row, 'question');
                if (count(array_unique($columns)) === count($columns)) {
                    $canonical = array_column($row, 'answer', 'question');
                    ksort($canonical, SORT_STRING);
                } else {
                    $canonical = $row;
                    usort($canonical, fn ($left, $right) => strcmp($left['question'], $right['question']));
                }
                $encoded = json_encode($row, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
                $fingerprint = json_encode($canonical, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
                $created += DB::table('evidence')->insertOrIgnore([
                    'fingerprint' => hash_hmac('sha256', $fingerprint, config('app.key')),
                    'payload' => Crypt::encryptString($encoded), 'publication' => 'pending',
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            return $created;
        });
        return redirect('/staff/evidence')->with('status', $created.' new private responses staged. '.(count($batch) - $created).' duplicates skipped.');
    }

    public function review(Request $request, int $id)
    {
        $this->authorizeReviewer($request);
        $data = $request->validate(['place_id' => 'required|integer|exists:places,id', 'publication' => 'required|in:allowed,declined,pending']);
        DB::transaction(function () use ($request, $id, $data) {
            $record = DB::table('evidence')->find($id);
            abort_unless($record, 404);
            $payload = json_decode(Crypt::decryptString($record->payload), true, flags: JSON_THROW_ON_ERROR);
            $summary = ProviderForm::summarize($payload);
            if ($data['publication'] === 'allowed'
                && ($summary['publication'] === 'declined' || in_array('publication', $summary['conflicts'], true))) {
                throw ValidationException::withMessages(['publication' => 'The response declined publication or contains conflicting answers. Record a new response with clear permission.']);
            }
            $places = array_values(array_unique(array_filter([$record->place_id, $data['place_id']])));
            DB::table('places')->whereIn('id', $places)->orderBy('id')->lockForUpdate()->get();
            $locked = DB::table('evidence')->lockForUpdate()->find($id);
            if ($locked->place_id != $record->place_id) {
                throw ValidationException::withMessages(['place_id' => 'Another reviewer changed the source. Reload and review that change.']);
            }
            DB::table('evidence')->where('id', $id)->update($data + ['reviewed_at' => now(), 'updated_at' => now()]);
            if ($data['publication'] !== 'allowed' || $data['place_id'] != $record->place_id) {
                DB::table('approved_assessments')->whereIn('assessment_id',
                    DB::table('assessment_sources')->where('evidence_id', $id)->select('assessment_id')
                )->delete();
            }
            DB::table('staff_events')->insert([
                'user_id' => $request->user()->id, 'action' => 'review', 'record_type' => 'evidence', 'record_id' => $id, 'created_at' => now(),
            ]);
        });
        return redirect('/staff/evidence?response='.$id)->with('status', 'Evidence review saved.');
    }

    private function authorizeReviewer(Request $request): void
    {
        abort_unless(in_array($request->user()->role, ['reviewer', 'admin'], true), 403);
    }
}
