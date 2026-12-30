<?php

use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\CaseReportController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\ClearanceController;
use App\Http\Controllers\CompanySettingsController;
use App\Http\Controllers\DocumentLayoutController;
use App\Http\Controllers\ContractController;
use App\Http\Controllers\FollowUpController;
use App\Http\Controllers\InstallmentController;
use App\Http\Controllers\InterviewController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\InvoicePaymentController;
use App\Http\Controllers\LeadDocumentController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\MeetingController;
use App\Http\Controllers\OpportunityController;
use App\Http\Controllers\PaperController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\StudentShortlistController;
use App\Http\Controllers\SuggestController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ActivityLogController;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login']);
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
Route::post('/register', [RegisterController::class, 'register']);

Route::get('/home', [HomeController::class, 'index'])->name('home');
Route::get('/home/ping', [HomeController::class, 'ping'])->name('home.ping');

Route::get('/opportunities', [OpportunityController::class, 'index'])->name('opportunities.index');
Route::post('/opportunities', [OpportunityController::class, 'store'])->name('opportunities.store');
Route::put('/opportunities/{opportunity}', [OpportunityController::class, 'update'])->name('opportunities.update')->middleware('role:admin,processing_team');
Route::delete('/opportunities/{opportunity}', [OpportunityController::class, 'destroy'])->name('opportunities.destroy')->middleware('role:admin,processing_team');
Route::post('/opportunities/{opportunity}/fee-file', [OpportunityController::class, 'uploadFee'])->name('opportunities.fee-file.upload')->middleware('role:admin,processing_team');
Route::get('/opportunities/{opportunity}/fee-file', [OpportunityController::class, 'downloadFee'])->name('opportunities.fee-file.download');
Route::post('/opportunities/{opportunity}/sessions',[OpportunityController::class, 'storeSession'])->name('opportunities.sessions.store');
Route::delete('/opportunities/sessions/{session}', [OpportunityController::class, 'destroySession'])->name('opportunities.sessions.destroy');

Route::get('/leads', [LeadController::class, 'index'])->name('leads.index');
Route::get('/leads/all', [LeadController::class, 'all'])->name('leads.all');
Route::get('/leads/follow-ups', [LeadController::class, 'followUps'])->name('leads.follow-ups');
Route::post('/leads', [LeadController::class, 'store'])->name('leads.store');
Route::patch('/leads/{lead}/cycle-status', [LeadController::class, 'cycleStatus'])->name('leads.cycle-status');
Route::patch('/leads/{lead}/profile', [LeadController::class, 'updateProfile'])->name('leads.update-profile');
Route::post('/leads/{lead}/move-to-followup', [LeadController::class, 'moveToFollowUp'])->name('leads.move-to-followup');
Route::get('/leads/{lead}/opportunities', [LeadController::class, 'browseOpportunities'])->name('leads.opportunities.browse');
Route::post('/leads/{lead}/opportunities', [LeadController::class, 'setOpportunity'])->name('leads.opportunities.set');
Route::post('/leads/{lead}/convert', [LeadController::class, 'convert'])->name('leads.convert');
Route::post('/leads/{lead}/email', [LeadController::class, 'sendEmail'])->name('leads.email');
Route::delete('/leads/{lead}', [LeadController::class, 'destroy'])->name('leads.destroy');
Route::post('/leads/{lead}/reminders', [LeadController::class, 'storeReminder'])->name('leads.reminders.store');
Route::patch('/reminders/{reminder}/complete', [LeadController::class, 'completeReminder'])->name('reminders.complete');
Route::patch('/reminders/{reminder}/snooze', [LeadController::class, 'snoozeReminder'])->name('reminders.snooze');
Route::delete('/reminders/{reminder}', [LeadController::class, 'destroyReminder'])->name('reminders.destroy');
Route::post('/leads/{lead}/documents', [LeadDocumentController::class, 'store'])->name('leads.documents.store');
Route::delete('/documents/{document}', [LeadDocumentController::class, 'destroy'])->name('documents.destroy');
Route::post('/leads/upload', [LeadController::class, 'upload'])->name('leads.upload');
Route::get('/leads/template', [LeadController::class, 'template'])->name('leads.template');

Route::get('/students', [StudentController::class, 'index'])->name('students.index');
Route::post('/students/register', [StudentController::class, 'registerPartnerStudent'])->name('students.register');
Route::post('/students/{student}/claim', [StudentController::class, 'claim'])->name('students.claim');
Route::get('/students/{student}/detail', [StudentController::class, 'detail'])->name('students.detail');
Route::get('/students/{student}/partner-view', [StudentController::class, 'partnerView'])->name('students.partner-view');
Route::post('/students/{student}/documents', [StudentController::class, 'uploadDocument'])->name('students.documents.store');
Route::get('/student-documents/{document}', [StudentController::class, 'downloadDocument'])->name('students.documents.download');
Route::delete('/student-documents/{document}', [StudentController::class, 'destroyDocument'])->name('students.documents.destroy');

// Opportunity shortlist on the Student Detail page (admin, processing team, assigned counselor).
Route::post('/students/{student}/shortlist', [StudentShortlistController::class, 'store'])->name('students.shortlist.store')->middleware('auth');
Route::patch('/student-shortlist/{item}/apply', [StudentShortlistController::class, 'apply'])->name('student-shortlist.apply')->middleware('auth');
Route::patch('/student-shortlist/{item}/remove', [StudentShortlistController::class, 'remove'])->name('student-shortlist.remove')->middleware('auth');
Route::patch('/student-shortlist/{item}/restore', [StudentShortlistController::class, 'restore'])->name('student-shortlist.restore')->middleware('auth');

Route::post('/students/{student}/applications', [ApplicationController::class, 'store'])->name('applications.store');
Route::patch('/applications/{application}/opportunity', [ApplicationController::class, 'assignOpportunity'])->name('applications.assign-opportunity')->middleware('auth');
Route::patch('/applications/{application}/stage', [ApplicationController::class, 'setStage'])->name('applications.set-stage');
Route::patch('/applications/{application}/cycle-app-stage', [ApplicationController::class, 'cycleAppStage'])->name('applications.cycle-app-stage');
Route::patch('/applications/{application}/cycle-visa-stage', [ApplicationController::class, 'cycleVisaStage'])->name('applications.cycle-visa-stage');
Route::patch('/applications/{application}/cycle-travel-status', [ApplicationController::class, 'cycleTravelStatus'])->name('applications.cycle-travel-status');
Route::delete('/applications/{application}', [ApplicationController::class, 'destroy'])->name('applications.destroy');
Route::post('/applications/{application}/notes', [ApplicationController::class, 'addNote'])->name('applications.notes.store');
Route::get('/application-note-files/{file}', [ApplicationController::class, 'downloadNoteFile'])->name('applications.note-files.download');
Route::delete('/application-note-files/{file}', [ApplicationController::class, 'destroyNoteFile'])->name('applications.note-files.destroy');

Route::post('/applications/{application}/interviews', [InterviewController::class, 'store'])->name('interviews.store');
Route::patch('/interviews/{interview}', [InterviewController::class, 'update'])->name('interviews.update');
Route::delete('/interviews/{interview}', [InterviewController::class, 'destroy'])->name('interviews.destroy');
Route::post('/interview-notices/seen', [InterviewController::class, 'markSeen'])->name('interviews.notices.seen');

Route::post('/applications/{application}/installments', [InstallmentController::class, 'store'])->name('installments.store');
Route::patch('/installments/{installment}/mark-paid', [InstallmentController::class, 'markPaid'])->name('installments.mark-paid');
Route::delete('/installments/{installment}', [InstallmentController::class, 'destroy'])->name('installments.destroy');

Route::get('/applications/{application}/clearance', [ClearanceController::class, 'show'])->name('clearance.show');
Route::patch('/applications/{application}/clearance', [ClearanceController::class, 'update'])->name('clearance.update');

Route::get('/papers', [PaperController::class, 'index'])->name('papers.index');
Route::post('/papers', [PaperController::class, 'store'])->name('papers.store');
Route::patch('/papers/{paper}/cycle-status', [PaperController::class, 'cycleStatus'])->name('papers.cycle-status');

Route::get('/followups', [FollowUpController::class, 'index'])->name('followups.index');
Route::get('/followups/all', [FollowUpController::class, 'all'])->name('followups.all');
Route::post('/followups', [FollowUpController::class, 'store'])->name('followups.store');
Route::patch('/followups/{followUp}/cycle-action', [FollowUpController::class, 'cycleAction'])->name('followups.cycle-action');
Route::delete('/followups/{followUp}', [FollowUpController::class, 'destroy'])->name('followups.destroy');

Route::get('/suggest', [SuggestController::class, 'index'])->name('suggest.index');
Route::get('/suggest/search', [SuggestController::class, 'search'])->name('suggest.search');

Route::get('/users', [UserController::class, 'index'])->name('users.index');
Route::post('/users', [UserController::class, 'store'])->name('users.store');
Route::patch('/users/{user}', [UserController::class, 'update'])->name('users.update');
Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

Route::get('/activity', [ActivityLogController::class, 'index'])->name('activity.index');

Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
Route::get('/invoices/create', [InvoiceController::class, 'create'])->name('invoices.create');
Route::post('/invoices', [InvoiceController::class, 'store'])->name('invoices.store');
Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
Route::delete('/invoices/{invoice}', [InvoiceController::class, 'destroy'])->name('invoices.destroy');
Route::post('/invoices/{invoice}/payment', [InvoicePaymentController::class, 'submit'])->name('invoices.payment.submit');
Route::get('/invoices/{invoice}/payment/proof', [InvoicePaymentController::class, 'proof'])->name('invoices.payment.proof');
Route::post('/invoices/{invoice}/payment/confirm', [InvoicePaymentController::class, 'confirm'])->name('invoices.payment.confirm');
Route::post('/invoices/{invoice}/payment/reject', [InvoicePaymentController::class, 'reject'])->name('invoices.payment.reject');
Route::get('/receipts', [ReceiptController::class, 'index'])->name('receipts.index');
Route::get('/receipts/create', [ReceiptController::class, 'create'])->name('receipts.create');
Route::post('/receipts', [ReceiptController::class, 'store'])->name('receipts.store');
Route::get('/receipts/{receipt}', [ReceiptController::class, 'show'])->name('receipts.show');
Route::get('/receipts/{receipt}/pdf', [ReceiptController::class, 'pdf'])->name('receipts.pdf');
Route::delete('/receipts/{receipt}', [ReceiptController::class, 'destroy'])->name('receipts.destroy');

Route::get('/company-settings', [CompanySettingsController::class, 'edit'])->name('company-settings.edit');
Route::patch('/company-settings', [CompanySettingsController::class, 'update'])->name('company-settings.update');

Route::get('/document-layout', [DocumentLayoutController::class, 'edit'])->name('document-layout.edit');
Route::patch('/document-layout', [DocumentLayoutController::class, 'update'])->name('document-layout.update');

Route::get('/cases', [CaseReportController::class, 'index'])->name('cases.index');
Route::get('/cases/{application}', [CaseReportController::class, 'show'])->name('cases.show');
Route::get('/reports/staff', [ReportController::class, 'staffMonthly'])->name('reports.staff');
Route::get('/reports/weekly', [ReportController::class, 'weeklyIndex'])->name('reports.weekly');
Route::get('/reports/weekly/processing', [ReportController::class, 'weeklyProcessing'])->name('reports.weekly.processing');
Route::get('/reports/weekly/counselor', [ReportController::class, 'weeklyCounselor'])->name('reports.weekly.counselor');
Route::post('/reports/weekly/submit', [ReportController::class, 'submitWeekly'])->name('reports.weekly.submit');
Route::get('/reports/weekly/{report}', [ReportController::class, 'weeklyShow'])->whereNumber('report')->name('reports.weekly.show');

Route::get('/contracts', [ContractController::class, 'index'])->name('contracts.index');
Route::get('/contracts/create', [ContractController::class, 'create'])->name('contracts.create');
Route::post('/contracts', [ContractController::class, 'store'])->name('contracts.store');
Route::get('/contracts/{contract}', [ContractController::class, 'show'])->name('contracts.show');
Route::get('/contracts/{contract}/pdf', [ContractController::class, 'pdf'])->name('contracts.pdf');
Route::get('/contracts/{contract}/edit', [ContractController::class, 'edit'])->name('contracts.edit');
Route::patch('/contracts/{contract}', [ContractController::class, 'update'])->name('contracts.update');
Route::delete('/contracts/{contract}', [ContractController::class, 'destroy'])->name('contracts.destroy');

// One-time: runs only PENDING migrations (never fresh/wipe). Needs admin login AND MIGRATE_TOKEN in .env.
// Remove this route after running it.
// Route::get('/admin/run-migrations', function (Request $request) {
//     // $token = config('app.migrate_token');
//     // abort_unless($token && hash_equals((string) $token, (string) $request->query('token')), 403);

//     Artisan::call('migrate', ['--force' => true]);

//     return response('<pre>'.e(Artisan::output()).'</pre>');
// })->middleware(['auth', 'role:admin'])->name('admin.run-migrations');
// Route::get('/admin/run-migrations', function (Request $request) {
//     Artisan::call('migrate', ['--force' => true]);
//     $migrateOutput = Artisan::output();

//     Artisan::call('optimize:clear');
//     $clearOutput = Artisan::output();

//     return response(
//         '<pre>'
//         . '<b>Migration Output:</b>' . "\n"
//         . e($migrateOutput)
//         . "\n\n<b>Optimize Clear Output:</b>\n"
//         . e($clearOutput)
//         . '</pre>'
//     );
// });

Route::get('/meetings', [MeetingController::class, 'index'])->name('meetings.index');
Route::get('/meetings/all', [MeetingController::class, 'all'])->name('meetings.all');
Route::post('/meetings', [MeetingController::class, 'store'])->name('meetings.store');
Route::get('/meetings/{meeting}/edit', [MeetingController::class, 'edit'])->name('meetings.edit');
Route::patch('/meetings/{meeting}', [MeetingController::class, 'update'])->name('meetings.update');
Route::patch('/meetings/{meeting}/status', [MeetingController::class, 'updateStatus'])->name('meetings.status')->middleware('auth');
Route::delete('/meetings/{meeting}', [MeetingController::class, 'destroy'])->name('meetings.destroy');
Route::post('/meeting-notices/seen', [MeetingController::class, 'markSeen'])->name('meetings.notices.seen');

Route::get('/tasks', [TaskController::class, 'index'])->name('tasks.index');
Route::post('/tasks', [TaskController::class, 'store'])->name('tasks.store');
Route::post('/tasks/{task}/complete', [TaskController::class, 'complete'])->name('tasks.complete');
Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy');

Route::get('/test/add-application', function (Request $request) {
    $studentId = (int) $request->query('student', 13);

    $applications = \Illuminate\Support\Facades\DB::table('applications')->where('student_id', $studentId)->get(['id', 'opportunity_id']);
    $opportunities = \Illuminate\Support\Facades\DB::table('opportunities')->orderBy('name')->get();
    $appliedIds = $applications->pluck('opportunity_id')->filter()->unique()->values()->all();
    $opportunityCount = $opportunities->count();
    $applicationCount = $applications->count();

    $optionRows = '';
    $rows = '';
    foreach ($opportunities as $opportunity) {
        $isApplied = in_array((int) $opportunity->id, $appliedIds, true);
        $label = htmlspecialchars($opportunity->name.($opportunity->country ? ' — '.$opportunity->country : ''), ENT_QUOTES);
        $optionRows .= '<option value="'.((int) $opportunity->id).'">'.$label.'</option>';

        $rows .= '<tr>'
            .'<td>'.((int) $opportunity->id).'</td>'
            .'<td>'.htmlspecialchars((string) $opportunity->name, ENT_QUOTES).'</td>'
            .'<td>'.htmlspecialchars((string) $opportunity->country, ENT_QUOTES).'</td>'
            .'<td>'.htmlspecialchars((string) $opportunity->type, ENT_QUOTES).'</td>'
            .'<td>'.htmlspecialchars((string) $opportunity->deadline, ENT_QUOTES).'</td>'
            .'<td>'.($isApplied ? '<span class="badge bg-success">yes</span>' : '<span class="text-muted">—</span>').'</td>'
            .'</tr>';
    }

    $applicationRows = '';
    foreach ($applications as $application) {
        $applicationRows .= '<tr><td>'.((int) $application->id).'</td><td>'.($application->opportunity_id ?? '—').'</td></tr>';
    }

    $html = <<<HTML
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Add Application Test — Student {$studentId}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f5f7fb; }
        .option-box { max-height: 340px; overflow-y: auto; }
    </style>
</head>
<body>
<div class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h4 mb-0">Add Application Test — Student #{$studentId}</h1>
        <a class="btn btn-outline-secondary btn-sm" href="/opportunities" target="_blank">Open /opportunities</a>
    </div>

    <div class="row g-3">
        <div class="col-lg-5">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h2 class="h6">Add Application dropdown</h2>
                    <input id="testSearch" type="text" class="form-control mb-2" placeholder="Search program, country, type..." autocomplete="off">
                    <select id="testSelect" class="form-select option-box" size="10">
                        <option value="">Choose program/journal…</option>
                        {$optionRows}
                    </select>
                    <div class="form-text">Visible options: <span id="optionCount">0</span> of {$opportunityCount}</div>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h2 class="h6">All opportunities in database ({$opportunityCount})</h2>
                    <div class="table-responsive" style="max-height: 420px; overflow: auto;">
                        <table class="table table-sm table-hover mb-0">
                            <thead><tr><th>ID</th><th>Name</th><th>Country</th><th>Type</th><th>Deadline</th><th>Applied</th></tr></thead>
                            <tbody>{$rows}</tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm mt-3">
                <div class="card-body">
                    <h2 class="h6">Applications for student #{$studentId} ({$applicationCount})</h2>
                    <div class="table-responsive">
                        <table class="table table-sm mb-0">
                            <thead><tr><th>Application ID</th><th>Opportunity ID</th></tr></thead>
                            <tbody>{$applicationRows}</tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
    const search = document.getElementById('testSearch');
    const select = document.getElementById('testSelect');
    const count = document.getElementById('optionCount');

    function render() {
        const q = search.value.toLowerCase().trim();
        let visible = 0;
        for (const option of select.options) {
            if (option.value === '') {
                option.hidden = false;
                visible++;
                continue;
            }
            option.hidden = q !== '' && !option.text.toLowerCase().includes(q);
            if (!option.hidden) visible++;
        }
        count.textContent = visible;
    }

    search.addEventListener('input', render);
    render();
</script>
</body>
</html>
HTML;

    return response($html)->header('Content-Type', 'text/html');
});
