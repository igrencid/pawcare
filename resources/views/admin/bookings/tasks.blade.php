@php
    $checklistActive = in_array(
        $booking->status,
        ['checked_in', 'in_progress'],
        true
    );

    $checklistQuery = \Illuminate\Support\Facades\DB::table('booking_tasks')
        ->where('booking_id', $booking->id);

    $checklistDate = (clone $checklistQuery)->max('task_date')
        ?? today()->toDateString();

    $checklistItems = (clone $checklistQuery)
        ->where('task_date', $checklistDate)
        ->orderBy('id')
        ->get();

    $checklistHistory = (clone $checklistQuery)
        ->where('task_date', '<', $checklistDate)
        ->orderByDesc('task_date')
        ->orderBy('id')
        ->paginate(15, ['*'], 'task_page');

    $checklistTotal = $checklistItems->count();

    $checklistCompleted = $checklistItems
        ->where('status', 'completed')->count();

    $checklistSkipped = $checklistItems
        ->where('status', 'skipped')->count();

    $checklistPending = $checklistItems
        ->where('status', 'pending')->count();

    $checklistProgress = $checklistTotal > 0
        ? round(($checklistCompleted / $checklistTotal) * 100)
        : 0;

    $checklistLabels = [
        'pending' => 'Belum dilakukan',
        'completed' => 'Sudah dilakukan',
        'skipped' => 'Dilewati',
    ];
@endphp

@if($checklistActive || $checklistTotal > 0)

<link rel="stylesheet"
      href="{{ asset('css/v19-checklist.css') }}?v=19.1.0">

<section class="admin-booking-card pc-checklist">

    <header class="pc-checklist-header">

        <div class="pc-checklist-heading">

            <h2>Perawatan harian</h2>

            <p>
                {{ \Illuminate\Support\Carbon::parse($checklistDate)
                    ->translatedFormat('d F Y') }}
            </p>

        </div>

        <span class="pc-checklist-header-icon"
              aria-hidden="true">

            <svg viewBox="0 0 24 24"
                 fill="none"
                 stroke="currentColor"
                 stroke-width="1.7"
                 stroke-linecap="round"
                 stroke-linejoin="round">

                <rect x="5" y="4" width="14"
                      height="17" rx="2"/>

                <rect x="9" y="2" width="6"
                      height="4" rx="1"/>

                <path d="m8 12 2 2 5-5"/>
                <path d="M8 17h8"/>

            </svg>

        </span>

    </header>

    <div class="pc-checklist-progress">

        <div class="pc-checklist-progress-heading">

            <span>Progres perawatan</span>

            <strong>
                {{ $checklistCompleted }} dari
                {{ $checklistTotal }} tugas
            </strong>

        </div>

        <div class="pc-checklist-track"
             role="progressbar"
             aria-label="Progres perawatan"
             aria-valuenow="{{ $checklistProgress }}"
             aria-valuemin="0"
             aria-valuemax="100">

            <span style="width: {{ $checklistProgress }}%"></span>

        </div>

        <div class="pc-checklist-stats">

            <span>{{ $checklistCompleted }} selesai</span>
            <span>{{ $checklistPending }} belum dilakukan</span>

            @if($checklistSkipped)
                <span>{{ $checklistSkipped }} dilewati</span>
            @endif

        </div>

    </div>

    @if($checklistActive && $checklistDate !== today()->toDateString())

        <p class="pc-checklist-info">
            Daftar ini berasal dari tanggal terakhir yang tersedia.
            Sinkronkan checklist untuk memperbarui tugas.
        </p>

    @endif

    <div class="pc-checklist-list">

        @forelse($checklistItems as $task)

            <article class="pc-checklist-item"
                     data-status="{{ $task->status }}">

                <div class="pc-checklist-row">

                    <span class="pc-checklist-status-icon"
                          aria-hidden="true">

                        @if($task->status === 'completed')

                            <svg viewBox="0 0 24 24"
                                 fill="none"
                                 stroke="currentColor"
                                 stroke-width="2.2"
                                 stroke-linecap="round"
                                 stroke-linejoin="round">

                                <path d="m6 12 4 4 8-8"/>

                            </svg>

                        @elseif($task->status === 'skipped')

                            <svg viewBox="0 0 24 24"
                                 fill="none"
                                 stroke="currentColor"
                                 stroke-width="2"
                                 stroke-linecap="round">

                                <path d="M7 12h10"/>

                            </svg>

                        @endif

                    </span>

                    <div class="pc-checklist-copy">

                        <strong>{{ $task->title }}</strong>

                        <span class="pc-checklist-status">
                            {{ $checklistLabels[$task->status]
                                ?? $task->status }}
                        </span>

                        @if($task->note)

                            <p class="pc-checklist-note-display">
                                {{ $task->note }}
                            </p>

                        @endif

                    </div>

                    @if($task->status === 'pending' && $checklistActive)

                        <details class="pc-checklist-action">

                            <summary aria-label="Tindakan tugas: {{ $task->title }}">

                                <svg viewBox="0 0 24 24"
                                     fill="currentColor"
                                     aria-hidden="true">

                                    <circle cx="5" cy="12" r="1.7"/>
                                    <circle cx="12" cy="12" r="1.7"/>
                                    <circle cx="19" cy="12" r="1.7"/>

                                </svg>

                            </summary>

                            <div class="pc-checklist-action-panel">

                                @if($task->task_key === 'monitoring_photo')

                                    <p class="pc-checklist-info">
                                        Unggah foto monitoring rutin
                                        terlebih dahulu sebelum menandai
                                        tugas ini selesai.
                                    </p>

                                @endif

                                <form method="POST"
                                      action="{{ route(
                                          'admin.bookings.tasks.resolve',
                                          [$booking, $task->id]
                                      ) }}">

                                    @csrf
                                    @method('PATCH')

                                    <input type="hidden"
                                           name="status"
                                           value="completed">

                                    <button type="submit"
                                            class="pc-checklist-button pc-checklist-primary">

                                        Tandai selesai

                                    </button>

                                </form>

                                <details class="pc-checklist-skip">

                                    <summary>
                                        Lewati dengan alasan
                                    </summary>

                                    <form method="POST"
                                          action="{{ route(
                                              'admin.bookings.tasks.resolve',
                                              [$booking, $task->id]
                                          ) }}">

                                        @csrf
                                        @method('PATCH')

                                        <input type="hidden"
                                               name="status"
                                               value="skipped">

                                        <label for="task-note-{{ $task->id }}">
                                            Alasan tugas dilewati
                                        </label>

                                        <textarea
                                            id="task-note-{{ $task->id }}"
                                            name="note"
                                            rows="3"
                                            maxlength="1000"
                                            placeholder="Tuliskan alasan..."
                                            required
                                        ></textarea>

                                        <button type="submit"
                                                class="pc-checklist-button pc-checklist-outline">

                                            Simpan alasan

                                        </button>

                                    </form>

                                </details>

                            </div>

                        </details>

                    @endif

                </div>

            </article>

        @empty

            <div class="pc-checklist-empty">

                <strong>Belum ada tugas perawatan</strong>

                <p>
                    Perbarui checklist untuk menampilkan tugas
                    berdasarkan layanan yang sedang berlangsung.
                </p>

            </div>

        @endforelse

    </div>

    @if($checklistActive)

        <footer class="pc-checklist-footer">

            <form method="POST"
                  action="{{ route(
                      'admin.bookings.tasks.generate',
                      $booking
                  ) }}">

                @csrf

                <button type="submit"
                        class="pc-checklist-button pc-checklist-primary pc-checklist-refresh">

                    <svg viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="1.8"
                         stroke-linecap="round"
                         stroke-linejoin="round"
                         aria-hidden="true">

                        <path d="M20 7v5h-5"/>
                        <path d="M4 17v-5h5"/>
                        <path d="M6 7a7 7 0 0 1 12-1l2 6"/>
                        <path d="M18 17a7 7 0 0 1-12 1l-2-6"/>

                    </svg>

                    Perbarui checklist

                </button>

            </form>

            <p>
                Tugas dibuat berdasarkan manfaat paket.
                Kebutuhan dasar dan keselamatan hewan tetap berlaku.
            </p>

        </footer>

    @endif

    @if($checklistHistory->total())

        <details class="pc-checklist-history"
                 @if(request()->has('task_page')) open @endif>

            <summary>
                Riwayat perawatan
                ({{ $checklistHistory->total() }})
            </summary>

            <div class="pc-checklist-history-list">

                @foreach($checklistHistory as $task)

                    <div class="pc-checklist-history-item">

                        <strong>{{ $task->title }}</strong>

                        <span>
                            {{ $task->task_date }} ·
                            {{ $checklistLabels[$task->status]
                                ?? $task->status }}
                        </span>

                        @if($task->note)
                            <p>{{ $task->note }}</p>
                        @endif

                        @if($task->status === 'pending' && $checklistActive)

                            <details class="pc-checklist-action">
                                <summary>Tindakan</summary>

                                <div class="pc-checklist-action-panel">

                                    <form method="POST"
                                          action="{{ route(
                                              'admin.bookings.tasks.resolve',
                                              [$booking, $task->id]
                                          ) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden"
                                               name="status"
                                               value="completed">
                                        <button type="submit"
                                                class="pc-checklist-button pc-checklist-primary">
                                            Tandai selesai
                                        </button>
                                    </form>

                                    <details class="pc-checklist-skip">

                                        <summary>Lewati dengan alasan</summary>

                                        <form method="POST"
                                              action="{{ route(
                                                  'admin.bookings.tasks.resolve',
                                                  [$booking, $task->id]
                                              ) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden"
                                                   name="status"
                                                   value="skipped">

                                            <label for="history-note-{{ $task->id }}">
                                                Alasan
                                            </label>

                                            <textarea
                                                id="history-note-{{ $task->id }}"
                                                name="note"
                                                maxlength="1000"
                                                rows="3"
                                                required
                                            ></textarea>

                                            <button type="submit"
                                                    class="pc-checklist-button pc-checklist-outline">
                                                Simpan alasan
                                            </button>

                                        </form>

                                    </details>

                                </div>
                            </details>

                        @endif

                    </div>

                @endforeach

                {{ $checklistHistory->links() }}

            </div>

        </details>

    @endif

</section>

@endif
