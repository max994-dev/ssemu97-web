<!-- Auth Modal -->
<div class="modal fade" id="authModal" tabindex="-1" aria-labelledby="authModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="authModalLabel">Login</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <!-- Login Form -->
                <div id="authLoginForm">
                    <form id="loginFormModal" method="post">
                        <div class="mb-3">
                            <label for="modal-username" class="form-label">Login</label>
                            <input type="text" class="form-control corner-brackets-simple" id="modal-username"
                                name="username" maxlength="10" placeholder="Login" required />
                        </div>
                        <div class="mb-3">
                            <label for="modal-password" class="form-label">Password</label>
                            <input type="password" class="form-control corner-brackets-simple" id="modal-password"
                                name="password" maxlength="10" placeholder="Password" required />
                        </div>
                        <div class="mb-3 d-none" id="loginMessageContainer">
                            <div class="alert" id="loginMessageModal"></div>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">SIGN IN</button>
                    </form>
                    <div class="text-center mt-3">
                        <span>Forgot Password? or </span>
                        <a href="#" data-bs-target="#authModal" data-bs-mode="register" class="text-teal">Sign
                            Up</a>
                    </div>
                </div>

                <!-- Register Form -->
                <div id="authRegisterForm" style="display:none;">
                    <form id="registerFormModal" method="post">
                        <input type="hidden" name="submit" value="register_account" />
                        <div class="mb-3">
                            <label for="modal-reg-username" class="form-label">Account Name</label>
                            <input type="text" class="form-control corner-brackets-simple" id="modal-reg-username"
                                name="username" maxlength="10" placeholder="Account Name" required />
                            <div id="modal-username-info" class="form-text"></div>
                        </div>
                        <div class="mb-3">
                            <label for="modal-reg-password" class="form-label">Password</label>
                            <input type="password" class="form-control corner-brackets-simple" id="modal-reg-password"
                                name="password" maxlength="10" placeholder="Password" required />
                            <div id="modal-password-info" class="form-text"></div>
                        </div>
                        <div class="mb-3">
                            <label for="modal-reg-repassword" class="form-label">Confirm Password</label>
                            <input type="password" class="form-control corner-brackets-simple" id="modal-reg-repassword"
                                name="repassword" maxlength="10" placeholder="Confirm Password" required />
                            <div id="modal-repassword-info" class="form-text"></div>
                        </div>
                        <div class="mb-3">
                            <label for="modal-reg-email" class="form-label">Email</label>
                            <input type="email" class="form-control corner-brackets-simple" id="modal-reg-email"
                                name="email" maxlength="50" placeholder="Email" required />
                            <div id="modal-email-info" class="form-text"></div>
                        </div>
                        <div class="mb-3">
                            <label for="modal-reg-squestion" class="form-label">Security Question</label>
                            <input type="text" class="form-control" id="modal-reg-squestion" name="squestion"
                                maxlength="20" placeholder="3-20 characters" required />
                        </div>
                        <div class="mb-3">
                            <label for="modal-reg-sanswer" class="form-label">Security Answer</label>
                            <input type="text" class="form-control" id="modal-reg-sanswer" name="sanswer" maxlength="20"
                                placeholder="3-20 characters" required />
                        </div>
                        <div class="mb-3 d-none" id="registerMessageContainer">
                            <div class="alert" id="registerMessageModal"></div>
                        </div>
                        <button type="submit" class="btn btn-primary w-100" id="registerSubmitBtn">SIGN
                            UP
                            NOW</button>
                    </form>
                    <div class="text-center mt-3">
                        <span>Forgot Password? or </span>
                        <a href="#" data-bs-target="#authModal" data-bs-mode="login" class="text-teal">Sign
                            In</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>