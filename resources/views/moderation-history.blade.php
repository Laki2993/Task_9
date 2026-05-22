@if(count($logs) == 0)
    <div class="empty">Нет проверенных комментариев</div>
@else
    @foreach($logs as $log)
        <div class="history-item">
            <div>
                <span class="status status-{{ $log['status'] }}">
                    @if($log['status'] == 'ok') OK
                    @elseif($log['status'] == 'spam')   SPAM
                    @elseif($log['status'] == 'toxic')  TOXIC
                    @else  REVIEW
                    @endif
                </span>
                <span class="history-time">{{ \Carbon\Carbon::parse($log['created_at'])->diffForHumans() }}</span>
            </div>
            <div class="history-comment">{{ Str::limit($log['comment'], 150) }}</div>
        </div>
    @endforeach
@endif