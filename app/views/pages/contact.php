<?php use App\Helpers\View; ?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <h1 class="mb-4">Contact Us</h1>
            <p class="text-muted mb-4">Have a question or need help? Reach out to our team and we'll get back to you as soon as possible.</p>

            <div class="row g-4">
                <div class="col-md-4">
                    <div class="card border-0 bg-light text-center h-100">
                        <div class="card-body">
                            <i class="bi bi-envelope display-5 text-primary"></i>
                            <h6 class="mt-3">Email</h6>
                            <a href="mailto:support@teobench.com" class="text-decoration-none">support@teobench.com</a>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card border-0 bg-light text-center h-100">
                        <div class="card-body">
                            <i class="bi bi-telephone display-5 text-primary"></i>
                            <h6 class="mt-3">Phone</h6>
                            <p class="mb-0 text-muted">+1 (555) 123-4567</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card border-0 bg-light text-center h-100">
                        <div class="card-body">
                            <i class="bi bi-geo-alt display-5 text-primary"></i>
                            <h6 class="mt-3">Address</h6>
                            <p class="mb-0 text-muted small">123 Commerce Ave<br>San Francisco, CA 94102</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- BUG-08: Stored HTML injection via message field - raw HTML stored in support_tickets -->
            <div class="card border-0 shadow-sm mt-4">
                <div class="card-body p-4">
                    <h4>Send a Message</h4>
                    <form method="POST" action="/contact">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Your Name</label>
                                <input type="text" name="name" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email Address</label>
                                <input type="email" name="email" class="form-control" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Subject</label>
                                <input type="text" name="subject" class="form-control" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Message</label>
                                <textarea name="message" class="form-control" rows="5" required placeholder="Describe your issue or question in detail..."></textarea>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary mt-3">Send Message</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
