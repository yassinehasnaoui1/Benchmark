<?php use App\Helpers\View; ?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h3 class="text-center mb-2">Forgot Password</h3>
                    <p class="text-muted text-center mb-4">Enter your email address and we'll send you a link to reset your password.</p>

                    <form method="POST" action="/forgot-password">
                        <div class="mb-3">
                            <label for="email" class="form-label">Email Address</label>
                            <input type="email" class="form-control" id="email" name="email" required autofocus>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 mb-3">Send Reset Link</button>
                    </form>

                    <div class="text-center">
                        <a href="/login" class="text-decoration-none small"><i class="bi bi-arrow-left"></i> Back to Sign In</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
