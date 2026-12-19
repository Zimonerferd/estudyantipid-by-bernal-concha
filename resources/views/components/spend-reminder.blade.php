@if ($show)
    <div class="reminder" role="status">
        <p class="reminder__text">
            <strong>Did you spend anything today?</strong>
            You haven’t logged an expense yet.
        </p>

        <div class="reminder__actions">
            @unless (request()->routeIs('student.expenses'))
                <form method="POST" action="{{ route('student.reminder.dismiss') }}">
                    @csrf
                    <input type="hidden" name="go" value="expenses">
                    <button type="submit" class="btn-lime">Yes, add it</button>
                </form>
            @endunless

            <form method="POST" action="{{ route('student.reminder.dismiss') }}">
                @csrf
                <button type="submit" class="link-btn">No, nothing today</button>
            </form>
        </div>
    </div>
@endif
