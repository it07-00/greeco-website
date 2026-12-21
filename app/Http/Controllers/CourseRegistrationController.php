<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCourseRegistrationRequest;
use App\Models\Course;
use App\Models\CourseRegistration;
use App\Services\CourseRegistrationQrCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class CourseRegistrationController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        if ($request->filled('course')) {
            $course = Course::query()
                ->where('slug', $request->string('course')->toString())
                ->where('is_active', true)
                ->firstOrFail();

            return redirect()->route('course-registration.create', [
                'course' => $course,
                'source' => 'qr',
            ]);
        }

        $courses = Course::query()
            ->with('category')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get();

        return view('course-registrations.index', compact('courses'));
    }

    public function create(Course $course): View
    {
        abort_unless($course->is_active, 404);

        $course->loadMissing('category');
        $otherCourses = Course::query()
            ->with('category:id,name')
            ->where('is_active', true)
            ->whereKeyNot($course->id)
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get(['id', 'course_category_id', 'title', 'slug', 'price']);

        return view('course-registrations.create', compact('course', 'otherCourses'));
    }

    public function store(
        StoreCourseRegistrationRequest $request,
        Course $course
    ): RedirectResponse {
        abort_unless($course->is_active, 404);

        $validated = $request->validated();

        $registration = DB::transaction(function () use (
            $course,
            $validated
        ): CourseRegistration {
            $isCompany = ($validated['registration_type'] ?? 'company') === 'company';

            $registration = CourseRegistration::create([
                'course_id' => $course->id,
                'code' => CourseRegistration::generateUniqueCode(),
                'registration_type' => $validated['registration_type'] ?? 'company',
                'company_name' => $isCompany ? $validated['company_name'] : null,
                'company_address' => $isCompany ? $validated['company_address'] : null,
                'tax_code' => $isCompany ? $validated['tax_code'] : null,
                'contact_name' => $validated['contact_name'],
                'contact_job_title' => $validated['contact_job_title'] ?? null,
                'contact_email' => $validated['contact_email'],
                'contact_phone' => $validated['contact_phone'],
                'attendee_count' => $isCompany ? (int) $validated['attendee_count'] : 1,
                'invoice_email' => $validated['invoice_email'] ?? null,
                'consultation_question' => $validated['consultation_question'] ?? null,
                'source' => $validated['source'],
                'status' => 'new',
                'consent_at' => now(),
            ]);

            // Individual registrants are the actual attendee; corporate rosters are finalized at quotation.
            if (! $isCompany) {
                $registration->attendees()->create([
                    'full_name' => $validated['contact_name'],
                    'job_title' => $validated['contact_job_title'] ?? null,
                    'email' => $validated['contact_email'],
                    'phone' => $validated['contact_phone'],
                ]);
            }

            return $registration;
        });

        return redirect()->route('course-registration.success', $registration);
    }

    public function success(CourseRegistration $registration): View
    {
        $registration->load(['course', 'attendees']);

        return view('course-registrations.success', compact('registration'));
    }

    public function qr(
        Request $request,
        Course $course,
        string $format,
        CourseRegistrationQrCode $qrCode,
    ): Response {
        abort_unless($course->is_active, 404);
        abort_unless(in_array($format, ['png', 'svg'], true), 404);

        $result = $qrCode->render($course, $format);
        $disposition = $request->boolean('download') ? 'attachment' : 'inline';
        $filename = 'qr-dang-ky-'.Str::slug($course->slug).'.'.$format;

        return response($result->getString(), 200, [
            'Content-Type' => $result->getMimeType(),
            'Content-Disposition' => $disposition.'; filename="'.$filename.'"',
            'Cache-Control' => 'public, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function selectionQr(
        Request $request,
        string $format,
        CourseRegistrationQrCode $qrCode,
    ): Response {
        abort_unless(in_array($format, ['png', 'svg'], true), 404);

        $result = $qrCode->renderSelection($format);
        $disposition = $request->boolean('download') ? 'attachment' : 'inline';
        $filename = 'qr-chung-dang-ky-khoa-hoc.'.$format;

        return response($result->getString(), 200, [
            'Content-Type' => $result->getMimeType(),
            'Content-Disposition' => $disposition.'; filename="'.$filename.'"',
            'Cache-Control' => 'public, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
