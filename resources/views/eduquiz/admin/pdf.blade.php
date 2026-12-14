<!doctype html>
<html lang="vi">
<head><meta charset="utf-8"><title>Kết quả GREECO EduQuiz</title>
<style>
    body { font-family: "DejaVu Sans", sans-serif; font-size: 8.5px; color: #162d50; }
    h1 { font-size: 18px; margin: 0 0 6px; }
    h2 { font-size: 12px; margin: 14px 0 6px; color: #0f2544; }
    p { margin: 0 0 8px; color: #475569; }
    table { width: 100%; border-collapse: collapse; table-layout: fixed; margin-bottom: 10px; }
    thead { display: table-header-group; }
    th, td { text-align: left; padding: 4px 5px; border: 1px solid #cbd5e1; overflow-wrap: break-word; }
    th { background: #eaf1fb; }
    .summary-table td { width: 25%; }
</style></head>
<body>
<h1>Kết quả GREECO EduQuiz</h1>
@if ($selectedRoom)
    <p>
        Phiên thi: <strong>{{ $selectedRoom->title }}</strong> (PIN {{ $selectedRoom->pin }})
        @if ($selectedRoom->company_name) · Doanh nghiệp: <strong>{{ $selectedRoom->company_name }}</strong> @endif
    </p>
@endif

@if (! empty($analytics))
    <h2>Tổng quan &amp; Phổ điểm</h2>
    <table class="summary-table">
        <tbody>
            <tr>
                <td><strong>Học viên theo phiên:</strong> {{ $analytics['participants'] }}</td>
                <td><strong>Lượt hoàn thành:</strong> {{ $analytics['completed'] }}</td>
                <td><strong>Điểm trung bình:</strong> {{ $analytics['average'] === null ? '—' : number_format($analytics['average'], 1, ',', '.').'%' }}</td>
                <td><strong>Điểm cao nhất:</strong> {{ $analytics['highest_percent'] === null ? '—' : $analytics['highest_score'].'/'.$analytics['highest_total'].' ('.number_format($analytics['highest_percent'], 1, ',', '.').'%)' }}</td>
            </tr>
        </tbody>
    </table>
    @if ($analytics['completed'] > 0)
        <table>
            <thead>
                <tr>
                    @foreach ($analytics['distribution'] as $band)
                        <th>{{ $band['label'] }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                <tr>
                    @foreach ($analytics['distribution'] as $band)
                        <td>{{ $band['count'] }} lượt ({{ number_format($band['percent'], 1, ',', '.') }}%)</td>
                    @endforeach
                </tr>
            </tbody>
        </table>
    @endif
@endif

@if (! empty($questionStats['questions']))
    <h2>Tỉ lệ đúng từng câu</h2>
    <table>
        <thead>
            <tr>
                <th style="width: 7%;">Câu</th>
                <th style="width: 48%;">Nội dung câu hỏi</th>
                <th style="width: 11%;">Lượt trả lời</th>
                <th style="width: 10%;">Đúng</th>
                <th style="width: 10%;">Sai</th>
                <th style="width: 14%;">Tỉ lệ đúng</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($questionStats['questions'] as $q)
                <tr>
                    <td>Câu {{ $q['number'] }}</td>
                    <td>{{ $q['prompt'] }}</td>
                    <td>{{ $q['answered'] }}</td>
                    <td>{{ $q['correct'] }}</td>
                    <td>{{ $q['wrong'] }}</td>
                    <td>{{ $q['correct_rate'] === null ? '—' : number_format($q['correct_rate'], 1, ',', '.').'%' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif

<h2>Chi tiết lượt làm bài</h2>
<table>
    <thead><tr>@foreach ($headers as $header)<th>{{ $header }}</th>@endforeach</tr></thead>
    <tbody>
    @forelse ($rows as $row)<tr>@foreach ($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>
    @empty<tr><td colspan="{{ count($headers) }}">Chưa có dữ liệu phù hợp.</td></tr>@endforelse
    </tbody>
</table>
</body>
</html>
