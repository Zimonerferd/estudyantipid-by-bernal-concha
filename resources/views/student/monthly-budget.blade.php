@extends('layouts.app')

@section('title', 'Monthly budget · Estudyantipid')

@php
    // ₱85, ₱1,400, ₱85.50 (decimals only when needed)
    $peso = fn ($n) => '₱' . (fmod((float) $n, 1) == 0 ? number_format($n) : number_format($n, 2));
    $over = $budget->remaining() < 0;
@endphp

@section('content')
    <header>
        <h1 class="page-title">Monthly budget</h1>
        <p class="page-sub">{{ $monthLabel }} · decide how much each category gets this month.</p>
    </header>

    @if (session('status') === 'saved')
        <p class="account-ok">Your monthly budget is saved.</p>
    @elseif (session('status') === 'reset')
        <p class="account-ok">Back to the suggested amounts.</p>
    @endif

    {{-- Summary --}}
    <section class="stats">
        <div class="card stat stat--highlight">
            <span class="stat__label">Monthly budget</span>
            <span class="stat__value">{{ $peso($budget->budget()) }}</span>
            <span class="stat__note">for spending, {{ $monthLabel }}</span>
        </div>

        <div class="card stat">
            <span class="stat__label">Spent so far</span>
            <span class="stat__value">{{ $peso($budget->spent()) }}</span>
            <span class="stat__note">{{ $budget->percentUsed() }}% of your budget</span>
        </div>

        <div class="card stat">
            <span class="stat__label">{{ $over ? 'Over budget by' : 'Remaining' }}</span>
            <span class="stat__value">{{ $peso(abs($budget->remaining())) }}</span>
            <span class="stat__note">{{ $over ? 'try to slow down' : 'still yours to spend' }}</span>
        </div>

        <div class="card stat">
            <span class="stat__label">Per day from now</span>
            <span class="stat__value">{{ $peso(floor($budget->dailyLeft())) }}</span>
            <span class="stat__note">for {{ $budget->daysLeft() }} {{ Str::plural('day', $budget->daysLeft()) }}</span>
        </div>
    </section>

    {{-- Progress per category --}}
    <section class="budget-grid">
        @foreach ($rows as $r)
            <article class="card budget-card">
                <div class="budget-card__head">
                    <h2 class="budget-card__name">{{ $r['category'] }}</h2>

                    @if ($r['status'] === 'near')
                        <span class="badge badge--warn">Near limit</span>
                    @elseif ($r['status'] === 'over')
                        <span class="badge badge--warn">Over budget</span>
                    @endif
                </div>

                <p class="budget-card__pct">{{ $r['percent'] }}%</p>
                <p class="budget-card__amt">{{ $peso($r['spent']) }} of {{ $peso($r['limit']) }}</p>

                <div class="budget__track">
                    <div class="budget__fill {{ $r['status'] !== 'ok' ? 'is-warn' : '' }}"
                         style="width: {{ min(100, $r['percent']) }}%"></div>
                </div>
            </article>
        @endforeach
    </section>

    {{-- Set the amounts --}}
    <section class="card limits-card">
        <h2 class="card__title">Set your monthly budget</h2>
        <p class="limits-help">
            Type how much you want to give each category this month.
            @unless ($budget->hasCustom())
                The amounts below are suggestions, so change them to what you can really spend.
            @endunless
        </p>

        <form method="POST" action="{{ route('student.monthly.update') }}" class="limits-form" novalidate>
            @csrf
            @method('PUT')

            <div class="limits">
                @foreach ($rows as $r)
                    <label class="limit-row">
                        <span class="limit-row__name">
                            {{ $r['category'] }}
                            @if ($r['is_savings'])<span class="limit-row__tag">savings target</span>@endif
                        </span>

                        <span class="limit-row__field">
                            <span class="limit-row__peso">₱</span>
                            <input type="number" name="limits[{{ $r['id'] }}]"
                                   value="{{ old('limits.' . $r['id'], $r['limit']) }}"
                                   step="0.01" min="0" inputmode="decimal" required
                                   @unless ($r['is_savings']) data-spending @endunless
                                   class="msg-input limit-input">
                        </span>

                        @error('limits.' . $r['id'])
                            <span class="msg-error limit-row__error">{{ $message }}</span>
                        @enderror
                    </label>
                @endforeach
            </div>

            <p class="limits-total">Total for spending <strong id="limits-total">{{ $peso($budget->budget()) }}</strong></p>

            <div class="form-actions">
                <button type="submit" class="btn-lime">Save budget</button>
            </div>
        </form>

        @if ($budget->hasCustom())
            <form method="POST" action="{{ route('student.monthly.reset') }}"
                  onsubmit="return confirm('Go back to the suggested amounts? Your own amounts will be removed.');">
                @csrf
                @method('DELETE')
                <button type="submit" class="link-btn link-btn--danger">Reset to suggested amounts</button>
            </form>
        @endif
    </section>

    {{-- Keeps "Total for spending" in step while typing --}}
    <script>
        (function () {
            var inputs = document.querySelectorAll('[data-spending]');
            var total = document.getElementById('limits-total');
            if (!inputs.length || !total) return;

            function update() {
                var sum = 0;
                inputs.forEach(function (input) { sum += parseFloat(input.value) || 0; });
                total.textContent = '₱' + sum.toLocaleString('en-PH', { maximumFractionDigits: 2 });
            }

            inputs.forEach(function (input) { input.addEventListener('input', update); });
        })();
    </script>
@endsection
