<form method="POST" action="{{ url('/logout') }}" style="margin:0; flex-shrink:0;" onsubmit="return confirm('Log Out?')">
    @csrf
    <button type="submit" class="logout-btn">Log Out</button>
</form>
