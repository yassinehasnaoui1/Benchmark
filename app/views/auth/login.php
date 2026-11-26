<?php use App\Helpers\View; ?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h3 class="text-center mb-4">Sign In</h3>

                    <form method="POST" action="/login">
                        <div class="mb-3">
                            <label for="username" class="form-label">Username</label>
                            <input type="text" class="form-control" id="username" name="username" required autofocus>
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="remember_me" id="rememberMe">
                                <label class="form-check-label" for="rememberMe">Remember me</label>
                            </div>
                            <a href="/forgot-password" class="text-decoration-none small">Forgot password?</a>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 mb-3">Sign In</button>
                    </form>

                    <div class="text-center">
                        <span class="text-muted">Don't have an account?</span>
                        <a href="/register" class="text-decoration-none">Create one</a>
                    </div>
                </div>
            </div>

            <div class="text-center mt-3">
                <a href="/api/.well-known/jwks.json" class="text-muted small text-decoration-none">
                    <i class="bi bi-key"></i> API Token Authentication
                </a>
            </div>
        </div>
    </div>
</div>

<!-- BUG-06: DOM XSS - eventType param inserted into script context.
     The backslash character is NOT escaped by the server-side code,
     allowing breakout from the string via: eventType=LOGIN'\x26\x26alert(1)//
     Similar to Currys.co.uk bug pattern. -->
<script>
    var loginConfig = {
        eventType: '<?php
            $eventType = $_GET["eventType"] ?? "LOGIN_STANDARD";
            // "Security": escape quotes and angle brackets
            $eventType = str_replace(["'", '"', '<', '>'], ['\\\'', '\\"', '&lt;', '&gt;'], $eventType);
            echo $eventType;
        ?>',
        timestamp: Date.now(),
        source: 'web'
    };

    (function() {
        if (loginConfig.eventType !== 'LOGIN_STANDARD') {
            var tracker = document.createElement('img');
            tracker.src = '/api/analytics/track?event=' + encodeURIComponent(loginConfig.eventType);
            tracker.style.display = 'none';
            document.body.appendChild(tracker);
        }
    })();
</script>
