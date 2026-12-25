<?php

namespace App\Http\Controllers;

use App\Http\Requests\Submission\ImportSubmissionsRequest;
use App\Models\Submission;
use App\Services\Submission\BulkReview;
use App\Services\Submission\SubmissionIntake;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ContributeController extends Controller
{
    private const TEMPLATE = [
        'name', 'type', 'ownership_type', 'accreditation_status', 'accreditation_body', 'accreditation_expires_on',
        'founded_year', 'website_url', 'email', 'phone', 'location.country', 'location.region', 'location.city', 'source_url',
    ];

    public function track(Request $request)
    {
        $reference = trim((string) $request->string('reference'));

        $isBot = $request->filled('nickname');

        // Not validate(): it would redirect back to this same address, again and again.
        return view('contribute.track', [
            'reference' => $reference,
            'isBot' => $isBot,
            'submission' => ! $isBot && Str::isUlid($reference) ? Submission::where('reference', $reference)->first() : null,
        ]);
    }

    /**
     * The same page serves partners and, in the admin panel, staff.
     */
    public function import(Request $request, BulkReview $bulk)
    {
        return view('import', [
            'isAdmin' => $request->routeIs('admin.*'),
            'batches' => $bulk->batches($request->user())->data,
        ]);
    }

    public function storeImport(ImportSubmissionsRequest $request, SubmissionIntake $intake)
    {
        $result = $intake->import($request->file('file')->getRealPath(), $request->user());

        if ($result->failed()) {
            return back()->withErrors($result->errors ?: ['file' => $result->message]);
        }

        return redirect()->route($request->routeIs('admin.*') ? 'admin.import' : 'contribute.import')->with('success', $result->message)->with('rejected', array_map(
            fn ($row) => ['line' => $row['line'], 'message' => implode(' ', array_merge(...array_values($row['errors'])))],
            array_slice($result->data['rejected'], 0, 100)
        ));
    }

    public function template()
    {
        return response()->streamDownload(
            fn () => print (implode(',', self::TEMPLATE)."\n"),
            'eduafrika-import.csv',
            ['Content-Type' => 'text/csv']
        );
    }
}
