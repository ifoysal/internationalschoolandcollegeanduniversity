@php($bnLocale = app()->getLocale() === 'bn')
<div class="card erp-card mb-4">
    <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
        <span class="fw-semibold">
            {{ __('portal.self.notices') }}
            @if ($unreadNotices > 0)
                <span class="badge bg-danger ms-1">{{ $unreadNotices }} {{ __('portal.self.unread') }}</span>
            @endif
        </span>
        @if ($unreadNotices > 0)
            <form method="POST" action="{{ route($readRoute ?? 'self.notices.read') }}">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-secondary">{{ __('portal.self.mark_all_read') }}</button>
            </form>
        @endif
    </div>
    <ul class="list-group list-group-flush">
        @foreach ($notices as $recipient)
            @php($notice = $recipient->notice)
            <li class="list-group-item {{ $recipient->read_at ? '' : 'bg-light' }}">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <div class="fw-semibold {{ $recipient->read_at ? '' : 'text-dark' }}">
                            {{ $bnLocale && $notice->title_bn ? $notice->title_bn : $notice->title }}
                            @if (! $recipient->read_at)<span class="badge bg-primary ms-1" style="font-size:.65rem">{{ __('portal.self.new') }}</span>@endif
                        </div>
                        @if ($notice->body)
                            <div class="small text-muted">{{ \Illuminate\Support\Str::limit(strip_tags($notice->body), 140) }}</div>
                        @endif
                        <div class="small text-muted mt-1">
                            {{ $notice->published_at?->format('d M Y') }}
                            @if ($notice->campus) · {{ $bnLocale && $notice->campus->name_bn ? $notice->campus->name_bn : $notice->campus->name_en }}@endif
                        </div>
                    </div>
                </div>
            </li>
        @endforeach
    </ul>
</div>
