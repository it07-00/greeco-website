<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreJobApplicationRequest;
use App\Models\JobApplication;
use App\Models\JobPosting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class RecruitmentController extends Controller
{
    public function index(): View
    {
        $jobs = Schema::hasTable('job_postings')
            ? JobPosting::query()->active()->get()
            : collect();

        return view('recruitment.index', [
            'jobs' => $jobs,
        ]);
    }

    public function show(JobPosting $jobPosting): View
    {
        abort_unless($jobPosting->is_active, 404);

        $otherJobs = JobPosting::query()
            ->active()
            ->where('id', '!=', $jobPosting->id)
            ->limit(6)
            ->get();

        return view('recruitment.show', [
            'job' => $jobPosting,
            'otherJobs' => $otherJobs,
        ]);
    }

    public function apply(StoreJobApplicationRequest $request, JobPosting $jobPosting): RedirectResponse
    {
        abort_unless($jobPosting->is_active, 404);

        $cvPath = $request->file('cv')->store('recruitment/cvs', 'public');

        JobApplication::query()->create([
            'job_posting_id' => $jobPosting->id,
            'full_name' => $request->string('full_name')->trim()->toString(),
            'birth_date' => $request->string('birth_date')->trim()->toString(),
            'gender' => $request->string('gender')->trim()->toString(),
            'email' => $request->string('email')->trim()->toString(),
            'phone' => $request->string('phone')->trim()->toString(),
            'address' => $request->string('address')->trim()->toString(),
            'cv_path' => $cvPath,
            'status' => 'new',
        ]);

        return redirect()
            ->to(website_route('recruitment.show', ['jobPosting' => $jobPosting->slug]) . '#apply-form')
            ->with('recruitment_success', __('Cảm ơn bạn đã ứng tuyển! Hồ sơ của bạn đã được gửi thành công đến bộ phận Tuyển dụng GREECO.'));
    }
}
