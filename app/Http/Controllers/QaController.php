<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreQaQuestionRequest;
use App\Models\QaQuestion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class QaController extends Controller
{
    public function index(Request $request): View
    {
        $activeTopic = trim((string) $request->query('topic', ''));
        if ($activeTopic !== '' && ! array_key_exists($activeTopic, QaQuestion::TOPICS)) {
            $activeTopic = '';
        }

        $search = trim((string) $request->query('search', ''));
        $prefilledKcn = trim((string) $request->query('kcn', ''));

        $questions = QaQuestion::query()
            ->published()
            ->when($activeTopic !== '', fn ($query) => $query->where('topic', $activeTopic))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery
                        ->where('title', 'like', "%{$search}%")
                        ->orWhere('question', 'like', "%{$search}%")
                        ->orWhere('answer', 'like', "%{$search}%")
                        ->orWhere('industrial_park', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('is_featured')
            ->orderByDesc('answered_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $totalAnswered = QaQuestion::query()->published()->count();

        return view('qa.index', [
            'questions' => $questions,
            'topics' => QaQuestion::TOPICS,
            'activeTopic' => $activeTopic,
            'search' => $search,
            'prefilledKcn' => $prefilledKcn,
            'totalAnswered' => $totalAnswered,
        ]);
    }

    public function store(StoreQaQuestionRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $qaQuestion = QaQuestion::query()->create([
            'code' => $this->generateCode(),
            'sender_name' => $validated['sender_name'],
            'company_name' => $validated['company_name'],
            'industrial_park' => $validated['industrial_park'] ?: null,
            'phone' => $validated['phone'],
            'email' => $validated['email'] ?: null,
            'topic' => $validated['topic'],
            'title' => $validated['title'],
            'question' => $validated['question'],
            'status' => 'pending',
            'is_public' => false,
        ]);

        return redirect()
            ->to(website_route('qa.index', array_filter([
                'kcn' => $qaQuestion->industrial_park,
            ])) . '#qa-form-card')
            ->with('qa_submitted', [
                'code' => $qaQuestion->code,
                'sender_name' => $qaQuestion->sender_name,
                'company_name' => $qaQuestion->company_name,
            ]);
    }

    private function generateCode(): string
    {
        do {
            $code = 'HD-'.now()->format('Ymd').'-'.Str::upper(Str::random(4));
        } while (QaQuestion::query()->where('code', $code)->exists());

        return $code;
    }
}
