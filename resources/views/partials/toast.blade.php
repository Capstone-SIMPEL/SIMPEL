@php
    $toasts = [];

    $successMessage = session('status') ?? session('success');

    if ($successMessage) {
        $toasts[] = [
            'type' => 'success',
            'title' => 'Berhasil',
            'message' => $successMessage,
            'duration' => 4200,
        ];
    }

    if (session('info')) {
        $toasts[] = [
            'type' => 'info',
            'title' => 'Informasi',
            'message' => session('info'),
            'duration' => 4600,
        ];
    }

    if (session('error')) {
        $toasts[] = [
            'type' => 'error',
            'title' => 'Perhatian',
            'message' => session('error'),
            'duration' => 5500,
        ];
    }
@endphp

<div class="toast-stack" data-toast-stack aria-live="polite" aria-atomic="true">
    @foreach ($toasts as $toast)
        <div
            class="toast toast-{{ $toast['type'] }}"
            data-toast
            data-toast-duration="{{ $toast['duration'] }}"
            role="{{ $toast['type'] === 'error' ? 'alert' : 'status' }}"
        >
            <div class="toast-icon" aria-hidden="true">
                @if ($toast['type'] === 'success')
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="20 6 9 17 4 12"/>
                    </svg>
                @elseif ($toast['type'] === 'error')
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="9"/>
                        <line x1="12" y1="8" x2="12" y2="12.5"/>
                        <line x1="12" y1="16" x2="12.01" y2="16"/>
                    </svg>
                @else
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="9"/>
                        <line x1="12" y1="11" x2="12" y2="16"/>
                        <line x1="12" y1="8" x2="12.01" y2="8"/>
                    </svg>
                @endif
            </div>

            <div class="toast-content">
                <strong class="toast-title">{{ $toast['title'] }}</strong>
                <p class="toast-message">{{ $toast['message'] }}</p>
            </div>

            <button type="button" class="toast-close" data-toast-close aria-label="Tutup notifikasi">
                &times;
            </button>

            <div class="toast-progress" aria-hidden="true">
                <div class="toast-progress-bar" style="animation-duration: {{ $toast['duration'] }}ms;"></div>
            </div>
        </div>
    @endforeach
</div>
