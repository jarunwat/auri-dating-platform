<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/helpers.php';
auri_start_session(AURI_USER_SESSION_NAME);
auri_send_security_headers();

$isSessionActive = !empty($_SESSION['user_id']);
$csrfToken = auri_csrf_token(AURI_USER_SESSION_NAME);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AURI — Find Your Perfect Match</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body>

<div id="app">

    <!-- ==================== AUTH & ONBOARDING FLOW ==================== -->
    <div id="step-0" class="screen auth-screen active">
        <div class="landing-screen">
            <div class="logo-area">
                <h1>🤍 AURI</h1>
                <p>Find Your Perfect Match</p>
            </div>
            <div class="features">
                <div class="feature-item"><div class="feature-icon">✨</div><div class="feature-text"><h3>Smart Matching</h3><p>Our algorithm finds people who share your interests</p></div></div>
                <div class="feature-item"><div class="feature-icon">💬</div><div class="feature-text"><h3>Real Connections</h3><p>Chat with matches and build meaningful relationships</p></div></div>
                <div class="feature-item"><div class="feature-icon">🛡️</div><div class="feature-text"><h3>Safe &amp; Secure</h3><p>Your privacy and safety are our top priorities</p></div></div>
            </div>
            <div class="landing-buttons">
                <button class="btn btn-white" onclick="nextStep(1)">Create Account</button>
                <button class="btn btn-outline" onclick="nextStep('login')">Log In</button>
            </div>
            <p class="terms-text">By continuing, you agree to our Terms of Service and Privacy Policy</p>
        </div>
    </div>

    <div id="step-login" class="screen auth-screen">
        <div class="card-screen">
            <div class="header"><button class="back-btn" onclick="nextStep(0)">← Back</button></div>
            <div class="title-row"><h2>🤍 Welcome Back</h2></div>
            <p class="subtitle" style="margin-bottom: 32px;">Enter your phone number to log in</p>
            <div class="form-group">
                <label class="form-label">Phone Number</label>
                <input type="tel" class="input-box" id="login-phone" placeholder="📞 e.g. 0800000001" oninput="document.getElementById('login-phone-error').style.display='none'">
                <div class="error-text" id="login-phone-error">⚠️ Please enter a valid phone number.</div>
                <p style="font-size:12px; color:var(--text-gray); margin-top:8px;">We'll send you a verification code</p>
            </div>
            <div style="margin-top: 16px;">
                <button class="btn btn-primary" onclick="nextStep('login-otp')">Send Code</button>
            </div>
            <p class="login-link" style="text-align: center; margin-top: 24px;">Don't have an account? <span onclick="nextStep(1)">Sign Up</span></p>
            <div class="divider-container">Or continue with</div>
            <div class="social-buttons">
                <button class="btn-social" type="button" onclick="alert('Social OAuth is not enabled in local prototype mode. Please sign in with phone OTP.')">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48" width="18px" height="18px"><path fill="#FFC107" d="M43.611,20.083H42V20H24v8h11.303c-1.649,4.657-6.08,8-11.303,8c-6.627,0-12-5.373-12-12c0-6.627,5.373-12,12-12c3.059,0,5.842,1.154,7.961,3.039l5.657-5.657C34.046,6.053,29.268,4,24,4C12.955,4,4,12.955,4,24c0,11.045,8.955,20,20,20c11.045,0,20-8.955,20-20C44,22.659,43.862,21.35,43.611,20.083z"/><path fill="#FF3D00" d="M6.306,14.691l6.571,4.819C14.655,15.108,18.961,12,24,12c3.059,0,5.842,1.154,7.961,3.039l5.657-5.657C34.046,6.053,29.268,4,24,4C16.318,4,9.656,8.337,6.306,14.691z"/><path fill="#4CAF50" d="M24,44c5.166,0,9.86-1.977,13.409-5.192l-6.19-5.238C29.211,35.091,26.715,36,24,36c-5.202,0-9.619-3.317-11.283-7.946l-6.522,5.025C9.505,39.556,16.227,44,24,44z"/><path fill="#1976D2" d="M43.611,20.083H42V20H24v8h11.303c-0.792,2.237-2.231,4.166-4.087,5.571c0.001-0.001,0.002-0.001,0.003-0.002l6.19,5.238C36.971,39.205,44,34,44,24C44,22.659,43.862,21.35,43.611,20.083z"/></svg>
                    Google
                </button>
                <button class="btn-social" type="button" onclick="alert('Social OAuth is not enabled in local prototype mode. Please sign in with phone OTP.')">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48" width="18px" height="18px"><path fill="#1976D2" d="M42,37c0,2.762-2.238,5-5,5H11c-2.761,0-5-2.238-5-5V11c0-2.762,2.239-5,5-5h26c2.762,0,5,2.238,5,5V37z"/><path fill="#FFF" d="M34.368,25H31v13h-5V25h-3v-4h3v-2.41c0-4.896,2.472-7.59,7.5-7.59h3v4h-2.267c-1.482,0-1.733,0.72-1.733,1.714V21h4L34.368,25z"/></svg>
                    Facebook
                </button>
            </div>
        </div>
    </div>

    <div id="step-login-otp" class="screen auth-screen">
        <div class="card-screen">
            <div class="header"><button class="back-btn" onclick="nextStep('login')">← Back</button></div>
            <div class="title-row"><h2>🤍 Welcome Back</h2></div>
            <h3 class="title-black" style="margin-top: 16px;">Verify your number</h3>
            <p class="subtitle">Enter the code sent to your phone</p>
            <div class="otp-container">
                <input type="text" maxlength="1" class="otp-box" onkeyup="moveToNext(this, 'log-otp2')">
                <input type="text" maxlength="1" class="otp-box" id="log-otp2" onkeyup="moveToNext(this, 'log-otp3')">
                <input type="text" maxlength="1" class="otp-box" id="log-otp3" onkeyup="moveToNext(this, 'log-otp4')">
                <input type="text" maxlength="1" class="otp-box" id="log-otp4" onkeyup="moveToNext(this, 'log-otp5')">
                <input type="text" maxlength="1" class="otp-box" id="log-otp5" onkeyup="moveToNext(this, 'log-otp6')">
                <input type="text" maxlength="1" class="otp-box" id="log-otp6" onkeyup="checkOTP('login')">
            </div>
            <div style="text-align:center; font-size:13px; color:var(--text-gray); margin-bottom:24px;">
                <p>Resend code in 58s</p>
                <p style="margin-top:8px; cursor:pointer;" onclick="nextStep('login')">Change phone number</p>
            </div>
            <div class="demo-mode-alert" id="login-demo-otp-alert"><strong>Demo mode:</strong> Requesting verification code...</div>
        </div>
    </div>

    <div id="step-1" class="screen auth-screen">
        <div class="card-screen">
            <div class="header"><button class="back-btn" onclick="nextStep(0)">← Back</button></div>
            <div class="title-row"><h2>🤍 Create Account</h2></div>
            <div class="progress-container"><div class="progress-bar-bg"><div class="progress-segment active"></div><div class="progress-segment"></div><div class="progress-segment"></div><div class="progress-segment"></div><div class="progress-segment"></div><div class="progress-segment"></div><div class="progress-segment"></div></div><p style="font-size:12px; color:var(--text-gray); margin-top:8px;">Step 1 of 7</p></div>
            <h3 class="title-black" style="font-size:18px;">Account Information</h3><br>
            <div class="form-group">
                <label class="form-label">Phone Number</label>
                <input type="tel" class="input-box" id="signup-phone" placeholder="📞 e.g. 0812345678" oninput="document.getElementById('signup-phone-error').style.display='none'">
                <div class="error-text" id="signup-phone-error">⚠️ Please enter a valid phone number.</div>
                <p style="font-size:12px; color:var(--text-gray); margin-top:8px;">We'll send you a verification code</p>
            </div>
            <div class="bottom-action">
                <button class="btn btn-primary" onclick="nextStep(1.5)">Send Code</button>
                <p class="login-link">Already have an account? <span onclick="nextStep('login')">Log In</span></p>
            </div>
        </div>
    </div>

    <div id="step-1-5" class="screen auth-screen">
        <div class="card-screen">
            <div class="header"><button class="back-btn" onclick="nextStep(1)">← Back</button></div>
            <div class="title-row"><h2>🤍 Create Account</h2></div>
            <div class="progress-container"><div class="progress-bar-bg"><div class="progress-segment active"></div><div class="progress-segment"></div><div class="progress-segment"></div><div class="progress-segment"></div><div class="progress-segment"></div><div class="progress-segment"></div><div class="progress-segment"></div></div><p style="font-size:12px; color:var(--text-gray); margin-top:8px;">Verifying Step 1 of 7</p></div>
            <h3 class="title-black">Verify your number</h3>
            <p class="subtitle">Enter the code sent to your phone</p>
            <div class="otp-container">
                <input type="text" maxlength="1" class="otp-box" onkeyup="moveToNext(this, 'otp2')">
                <input type="text" maxlength="1" class="otp-box" id="otp2" onkeyup="moveToNext(this, 'otp3')">
                <input type="text" maxlength="1" class="otp-box" id="otp3" onkeyup="moveToNext(this, 'otp4')">
                <input type="text" maxlength="1" class="otp-box" id="otp4" onkeyup="moveToNext(this, 'otp5')">
                <input type="text" maxlength="1" class="otp-box" id="otp5" onkeyup="moveToNext(this, 'otp6')">
                <input type="text" maxlength="1" class="otp-box" id="otp6" onkeyup="checkOTP('signup')">
            </div>
            <div style="text-align:center; font-size:13px; color:var(--text-gray); margin-bottom:24px;">
                <p>Resend code in 58s</p>
                <p style="margin-top:8px; cursor:pointer;" onclick="nextStep(1)">Change phone number</p>
            </div>
            <div class="demo-mode-alert" id="signup-demo-otp-alert"><strong>Demo mode:</strong> Requesting verification code...</div>
            <div class="bottom-action"><p class="login-link">Already have an account? <span onclick="nextStep('login')">Log In</span></p></div>
        </div>
    </div>

    <div id="step-1-7" class="screen auth-screen">
        <div class="card-screen">
            <div class="header"><button class="back-btn" onclick="nextStep(1.5)">← Back</button></div>
            <div class="title-row"><h2>🤍 Create Account</h2></div>
            <div class="progress-container"><div class="progress-bar-bg"><div class="progress-segment active"></div><div class="progress-segment active" style="opacity: 0.5;"></div><div class="progress-segment"></div><div class="progress-segment"></div><div class="progress-segment"></div><div class="progress-segment"></div><div class="progress-segment"></div></div><p style="font-size:12px; color:var(--text-gray); margin-top:8px;">Verifying Step 1 of 7</p></div>

            <h3 class="title-black">Verify your identity</h3>
            <p class="subtitle">Upload a photo of your ID card to ensure safety for all users</p>

            <div class="info-box privacy-box"><div class="privacy-icon">🛡️</div><div class="privacy-text"><h4>Your privacy is protected</h4><p>Your ID information is encrypted and only used for verification</p></div></div>
            <div class="info-box guidelines-box"><h4>Photo guidelines:</h4><ul><li>Make sure all text is clearly visible</li><li>Avoid glare or shadows</li><li>Use good lighting</li><li>Keep the card flat and in frame</li></ul></div>

            <div class="upload-id-box-wrapper">
                <div class="upload-id-box" id="uploadBox">
                    <div class="upload-icon-circle">💳</div>
                    <div class="upload-placeholder-text">
                        <h4>Upload ID Card</h4>
                        <p>Take a photo or upload from gallery</p>
                        <span class="choose-file-link">↑ Choose file</span>
                    </div>
                    <img src="" alt="ID Preview" class="preview-image" id="idPreviewImage">
                    <input type="file" id="id-upload" style="display:none;" accept="image/*" onclick="event.stopPropagation()">
                </div>
            </div>

            <div class="action-buttons">
                <button class="btn btn-outline-dark" id="takePhotoBtn">📷 Take a photo</button>
                <button class="btn btn-primary" id="idContinueBtn" style="display:none;" onclick="nextStep(2)">Continue</button>
            </div>
            <span class="skip-link" onclick="nextStep(2)">Skip for now (verification required later)</span>
        </div>
    </div>

    <div id="step-2" class="screen auth-screen">
        <div class="card-screen">
            <div class="header"><button class="back-btn" onclick="nextStep(1.7)">← Back</button></div>
            <div class="progress-container"><div class="progress-text"><span>Step 2 of 7</span><span style="color:var(--primary-purple); font-weight:600;">29%</span></div><div class="progress-continuous"><div class="progress-fill" style="width:29%;"></div></div></div>

            <h3 class="title-black">What's your name?</h3>
            <p class="subtitle">We keep your real name private</p>

            <div class="form-group">
                <label class="form-label">Legal First Name</label>
                <input type="text" class="input-box" id="first-name-input" placeholder="First Name">
            </div>

            <div class="form-group">
                <label class="form-label">Legal Last Name</label>
                <input type="text" class="input-box" id="last-name-input" placeholder="Last Name">
            </div>

            <div class="form-group" style="margin-bottom: 32px;">
                <label class="form-label">Display Name</label>
                <input type="text" class="input-box" id="display-name-input" placeholder="Name you want others to see">
                <p style="font-size:12px; color:var(--text-gray); margin-top:6px;">*This name will be shown on your profile</p>
                <div class="error-text" id="name-error">⚠️ Please fill in all 3 fields.</div>
            </div>

            <div class="form-group">
                <label class="form-label">Birth Date</label>
                <div class="date-selects">
                    <select id="dob-day" onchange="document.getElementById('dob-error').style.display='none'"><option value="">Day</option></select>
                    <select id="dob-month" onchange="document.getElementById('dob-error').style.display='none'"><option value="">Month</option></select>
                    <select id="dob-year" onchange="document.getElementById('dob-error').style.display='none'"><option value="">Year</option></select>
                </div>
                <div class="error-text" id="dob-error">⚠️ Please select your complete date of birth.</div>
            </div>

            <div class="bottom-action"><button class="btn btn-primary" onclick="nextStep(3)">Next</button></div>
        </div>
    </div>

    <div id="step-3" class="screen auth-screen">
        <div class="card-screen">
            <div class="progress-container"><div class="progress-text"><span>Step 3 of 7</span><span style="color:var(--primary-purple); font-weight:600;">43%</span></div><div class="progress-continuous"><div class="progress-fill" style="width:43%;"></div></div></div>

            <h3 class="title-black">I am a</h3>
            <p class="subtitle">Select your gender</p>

            <div class="selection-list" id="gender-list">
                <div class="select-item" onclick="selectOption(this)">Male</div>
                <div class="select-item" onclick="selectOption(this)">Female</div>
                <div class="select-item" onclick="selectOption(this)">Non-Binary</div>
                <div class="select-item" onclick="selectOption(this)">Other</div>
            </div>
            <div class="error-text" id="gender-error" style="text-align:center; margin-top:10px;">⚠️ Please select your gender.</div>

            <div class="bottom-action btn-row" style="margin-top:auto;"><button class="btn btn-light" onclick="nextStep(2)">Back</button><button class="btn btn-primary" onclick="nextStep(4)">Next</button></div>
        </div>
    </div>

    <div id="step-4" class="screen auth-screen">
        <div class="card-screen">
            <div class="progress-container"><div class="progress-text"><span>Step 4 of 7</span><span style="color:var(--primary-purple); font-weight:600;">57%</span></div><div class="progress-continuous"><div class="progress-fill" style="width:57%;"></div></div></div>

            <h3 class="title-black">Add photos</h3>
            <p class="subtitle">Upload at least 2 photos (max 6)</p>

            <div class="photo-grid">
                <div class="photo-upload main" onclick="document.getElementById('photo-1').click()">
                    <div class="upload-content">↑<br>Main</div>
                    <img class="photo-img" id="img-preview-1" alt="Photo 1">
                    <input type="file" id="photo-1" style="display:none;" accept="image/*" onclick="event.stopPropagation()" onchange="previewProfilePhoto(this, 'img-preview-1')">
                </div>
                <div class="photo-upload" onclick="document.getElementById('photo-2').click()">
                    <div class="upload-content">↑<br>2</div>
                    <img class="photo-img" id="img-preview-2" alt="Photo 2">
                    <input type="file" id="photo-2" style="display:none;" accept="image/*" onclick="event.stopPropagation()" onchange="previewProfilePhoto(this, 'img-preview-2')">
                </div>
                <div class="photo-upload" onclick="document.getElementById('photo-3').click()">
                    <div class="upload-content">↑<br>3</div>
                    <img class="photo-img" id="img-preview-3" alt="Photo 3">
                    <input type="file" id="photo-3" style="display:none;" accept="image/*" onclick="event.stopPropagation()" onchange="previewProfilePhoto(this, 'img-preview-3')">
                </div>
                <div class="photo-upload" onclick="document.getElementById('photo-4').click()">
                    <div class="upload-content">↑<br>4</div>
                    <img class="photo-img" id="img-preview-4" alt="Photo 4">
                    <input type="file" id="photo-4" style="display:none;" accept="image/*" onclick="event.stopPropagation()" onchange="previewProfilePhoto(this, 'img-preview-4')">
                </div>
                <div class="photo-upload" onclick="document.getElementById('photo-5').click()">
                    <div class="upload-content">↑<br>5</div>
                    <img class="photo-img" id="img-preview-5" alt="Photo 5">
                    <input type="file" id="photo-5" style="display:none;" accept="image/*" onclick="event.stopPropagation()" onchange="previewProfilePhoto(this, 'img-preview-5')">
                </div>
                <div class="photo-upload" onclick="document.getElementById('photo-6').click()">
                    <div class="upload-content">↑<br>6</div>
                    <img class="photo-img" id="img-preview-6" alt="Photo 6">
                    <input type="file" id="photo-6" style="display:none;" accept="image/*" onclick="event.stopPropagation()" onchange="previewProfilePhoto(this, 'img-preview-6')">
                </div>
            </div>

            <p id="photo-count-text" style="text-align:center; font-size:12px; color:var(--text-gray); margin-bottom:5px;">0/6 photos uploaded</p>
            <div class="error-text" id="photo-error" style="text-align:center; margin-bottom:15px; font-weight:600;">⚠️ You need to upload at least 2 photos to continue.</div>

            <div class="bottom-action btn-row"><button class="btn btn-light" onclick="nextStep(3)">Back</button><button class="btn btn-primary" onclick="nextStep(5)">Continue</button></div>
        </div>
    </div>

    <div id="step-5" class="screen auth-screen">
        <div class="card-screen">
            <div class="progress-container"><div class="progress-text"><span>Step 5 of 7</span><span style="color:var(--primary-purple); font-weight:600;">71%</span></div><div class="progress-continuous"><div class="progress-fill" style="width:71%;"></div></div></div>

            <h3 class="title-black">Tell us about yourself</h3>
            <p class="subtitle">Share what makes you unique</p>

            <div class="form-group">
                <label class="form-label">About Me *</label>
                <textarea class="input-box" id="about-me-input" rows="4" maxlength="500" placeholder="Write something interesting about yourself..."></textarea>
                <div style="text-align:right; font-size:12px; color:var(--text-gray); margin-top:4px;" id="about-char-count">0/500</div>
                <div class="error-text" id="about-error">⚠️ Please tell us a bit about yourself.</div>
            </div>

            <div class="form-group">
                <label class="form-label">Job Title (Optional)</label>
                <input type="text" class="input-box" id="signup-job-input" placeholder="e.g. Software Engineer">
            </div>

            <div class="form-group">
                <label class="form-label">Education (Optional)</label>
                <input type="text" class="input-box" id="signup-edu-input" placeholder="e.g. Chulalongkorn University">
            </div>

            <div class="form-group">
                <label class="form-label">Interests * (Select at least 3, max 5)</label>
                <div class="interests-grid" id="interests-list-signup">
                    <div class="interest-pill" onclick="toggleSignupInterest(this)">Travel</div>
                    <div class="interest-pill" onclick="toggleSignupInterest(this)">Photography</div>
                    <div class="interest-pill" onclick="toggleSignupInterest(this)">Hiking</div>
                    <div class="interest-pill" onclick="toggleSignupInterest(this)">Coffee</div>
                    <div class="interest-pill" onclick="toggleSignupInterest(this)">Music</div>
                    <div class="interest-pill" onclick="toggleSignupInterest(this)">Art</div>
                    <div class="interest-pill" onclick="toggleSignupInterest(this)">Sports</div>
                    <div class="interest-pill" onclick="toggleSignupInterest(this)">Cooking</div>
                    <div class="interest-pill" onclick="toggleSignupInterest(this)">Reading</div>
                    <div class="interest-pill" onclick="toggleSignupInterest(this)">Yoga</div>
                    <div class="interest-pill" onclick="toggleSignupInterest(this)">Gaming</div>
                    <div class="interest-pill" onclick="toggleSignupInterest(this)">Fitness</div>
                    <div class="interest-pill" onclick="toggleSignupInterest(this)">Movies</div>
                    <div class="interest-pill" onclick="toggleSignupInterest(this)">Fashion</div>
                    <div class="interest-pill" onclick="toggleSignupInterest(this)">Food</div>
                    <div class="interest-pill" onclick="toggleSignupInterest(this)">Tech</div>
                    <div class="interest-pill" onclick="toggleSignupInterest(this)">Design</div>
                </div>
                <div class="error-text" id="interests-error">⚠️ Please select between 3 and 5 interests.</div>
            </div>

            <div class="bottom-action btn-row" style="margin-top:24px;">
                <button class="btn btn-light" onclick="nextStep(4)">Back</button>
                <button class="btn btn-primary" onclick="nextStep(6)">Continue</button>
            </div>
        </div>
    </div>

    <div id="step-6" class="screen auth-screen">
        <div class="card-screen">
            <div class="progress-container"><div class="progress-text"><span>Step 6 of 7</span><span style="color:var(--primary-purple); font-weight:600;">86%</span></div><div class="progress-continuous"><div class="progress-fill" style="width:86%;"></div></div></div>
            <h3 class="title-black">Set your preferences</h3>
            <p class="subtitle">Who would you like to meet?</p>
            <div class="form-group">
                <label class="form-label">Show me</label>
                <div class="selection-list">
                    <div class="select-item" onclick="selectOption(this)">Men</div>
                    <div class="select-item" onclick="selectOption(this)">Women</div>
                    <div class="select-item active" onclick="selectOption(this)">Everyone</div>
                </div>
            </div>
            <div class="slider-group"><div class="slider-header"><span>Age range:</span> <span id="age-val">18 - 35</span></div><input type="range" min="18" max="120" value="35" oninput="document.getElementById('age-val').innerText = '18 - ' + this.value"></div>
            <div class="slider-group"><div class="slider-header"><span>Maximum distance:</span> <span id="dist-val">50 km</span></div><input type="range" min="1" max="100" value="50" oninput="document.getElementById('dist-val').innerText = this.value + ' km'"></div>
            <div class="toggle-row"><div class="toggle-text"><h4>Show me on Discover</h4><p>Turn off to browse invisibly</p></div><label class="switch"><input type="checkbox" checked><span class="slider-toggle"></span></label></div>
            <div class="bottom-action btn-row" style="margin-top:24px;"><button class="btn btn-light" onclick="nextStep(5)">Back</button><button class="btn btn-primary" onclick="nextStep(7)">Continue</button></div>
        </div>
    </div>

    <div id="step-7" class="screen auth-screen">
        <div class="card-screen">
            <div class="progress-container"><div class="progress-text"><span>Step 7 of 7</span><span style="color:var(--primary-purple); font-weight:600;">100%</span></div><div class="progress-continuous"><div class="progress-fill" style="width:100%;"></div></div></div>
            <h3 class="title-black">What are you looking for?</h3>
            <p class="subtitle">This helps us show you better matches</p>

            <div id="intent-list">
                <div class="intent-card" onclick="selectOption(this)"><div class="intent-icon icon-red">🤍</div><div class="intent-text"><h4>Long-term relationship</h4><p>Ready to find "the one"</p></div></div>
                <div class="intent-card" onclick="selectOption(this)"><div class="intent-icon icon-orange">☕</div><div class="intent-text"><h4>Something casual</h4><p>Let's see where it goes</p></div></div>
                <div class="intent-card" onclick="selectOption(this)"><div class="intent-icon icon-blue">👋</div><div class="intent-text"><h4>New friends</h4><p>Looking to expand my circle</p></div></div>
            </div>

            <div class="error-text" id="intent-error" style="text-align:center; margin-top:4px;">⚠️ Please select what you are looking for.</div>
            <p style="text-align:center; font-size:12px; color:var(--text-gray); margin: 16px 0;">You can always change this later in settings</p>

            <div class="bottom-action btn-row">
                <button class="btn btn-light" onclick="nextStep(6)">Back</button>
                <button class="btn btn-primary" onclick="completeSignup()">Complete</button>
            </div>
        </div>
    </div>

    <!-- ==================== DISCOVER SCREEN ==================== -->
    <div id="app-discover" class="screen has-bottom-nav">
        <div class="app-header">
            <div class="app-logo gradient-text">✨ Discover</div>
        </div>

        <div class="discover-container">
            <div class="empty-state" id="empty-state">
                <div class="pulse-circle"><img id="empty-state-avatar" src="https://images.unsplash.com/photo-1517841905240-472988babdf9?w=150&q=80" alt="Me"></div>
                <h3 style="color:var(--text-dark); margin-bottom:8px;">No new profiles</h3>
                <p style="font-size:14px; max-width: 80%;">You've seen everyone in your area. Try adjusting your preferences!</p>
                <button class="btn btn-light" style="margin-top: 24px; width: auto; padding: 10px 24px;" onclick="switchTab('settings'); switchSettingsTab('discovery')">Edit Preferences</button>
                <button class="btn btn-outline" style="margin-top: 12px; width: auto; color: var(--primary-pink); border-color: var(--primary-pink);" onclick="handleUndo('discover')">↺ Undo Last Swipe</button>
            </div>

            <div class="card-stack" id="card-stack">
                <div class="discover-card" id="card-back" style="z-index: 1;">
                    <div class="card-img-area">
                        <img src="" class="card-img" id="discover-img-next" alt="Profile">
                        <div class="card-gradient"></div>
                        <div class="card-info"><div class="card-name" id="discover-name-next"></div><div class="card-dist" id="discover-dist-next"></div></div>
                    </div>
                    <div class="card-details">
                        <div class="card-bio" id="discover-bio-next"></div>
                        <div class="pill-container" id="discover-pills-next"></div>
                    </div>
                </div>

                <div class="discover-card" id="card-front" style="z-index: 2;">
                    <div class="swipe-stamp stamp-like" id="stamp-like">LIKE</div>
                    <div class="swipe-stamp stamp-nope" id="stamp-nope">NOPE</div>
                    <div class="card-img-area">
                        <div class="photo-indicators" id="discover-indicators-front"></div>
                        <div class="photo-nav-left" onclick="changeDiscoverPhoto('prev', event)"></div>
                        <div class="photo-nav-right" onclick="changeDiscoverPhoto('next', event)"></div>

                        <img src="" class="card-img" id="discover-img" alt="Profile">
                        <div class="card-gradient"></div>

                        <button class="card-menu-btn" onclick="toggleMenu('discover', event)">⋮</button>
                        <div class="card-popup-menu" id="menu-discover">
                            <button class="menu-action" onclick="alertReport('discover')">🏳️ Report <span class="menu-name-placeholder"></span></button>
                            <button class="menu-action text-red" onclick="alertBlock('discover')">🚫 Block <span class="menu-name-placeholder"></span></button>
                        </div>

                        <div class="card-info">
                            <div class="card-name" id="discover-name">Name</div>
                            <div class="card-dist" id="discover-dist">📍 Distance</div>
                        </div>
                    </div>
                    <div class="card-details">
                        <div class="card-bio" id="discover-bio">Bio</div>
                        <div class="pill-container" id="discover-pills"></div>
                    </div>
                </div>
            </div>

            <div class="action-row" id="action-row">
                <button class="circle-btn btn-nope" onclick="buttonSwipe('discover', false)">✕</button>
                <button class="circle-btn btn-like" onclick="buttonSwipe('discover', true)">🤍</button>
                <button class="circle-btn btn-undo" id="btn-undo" onclick="handleUndo('discover')">↺</button>
            </div>
        </div>
    </div>

    <!-- ==================== LIKES SCREEN ==================== -->
    <div id="app-likes" class="screen has-bottom-nav">
        <div class="header" style="padding: 16px 20px; color: white; z-index: 5;">
            <button class="back-btn" onclick="switchTab('discover')" style="color:white; font-size:16px;">←</button>
            <div style="font-size: 16px; font-weight: 700;" id="likes-title">🤍 0 Likes</div>
            <div style="width: 20px;"></div>
        </div>

        <div id="likes-empty-view" class="empty-state" style="display: none; padding: 40px 20px; flex-direction: column; justify-content: center; align-items: center; height: 100%; z-index: 10;">
            <div class="pulse-circle" style="background: rgba(255,255,255,0.2); margin-bottom: 30px; width: 100px; height: 100px; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                <span id="likes-empty-icon" style="font-size: 50px;">🔍</span>
            </div>

            <div id="empty-premium-content" style="display: none; width: 100%; text-align: center;">
                <h3 style="color:white; margin-bottom:8px; font-size: 22px; font-weight: 800;">Your Spotlight is Ready</h3>
                <p style="font-size:14px; color: rgba(255,255,255,0.8); margin-bottom: 25px; line-height: 1.5;">
                    No new likes yet<br>Let's get you to the top of their stack!
                </p>
                <div style="background: rgba(255,255,255,0.15); border-radius: 20px; padding: 20px; margin-bottom: 25px; border: 1px solid rgba(255,255,255,0.2); text-align: left;">
                    <div style="font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: #FFD700; font-weight: 800; margin-bottom: 8px;">💎 Premium Tip</div>
                    <p style="font-size: 13px; line-height: 1.5; color: white;">Profiles with a clear bio get <b>more engagement</b>. Try adding your favorite hobby!</p>
                </div>
                <button class="btn btn-white" style="color: #FF8A00; font-weight: 800; box-shadow: 0 8px 20px rgba(0,0,0,0.2); width: auto; padding: 14px 40px;" onclick="activateBoost()">
                    🚀 Activate Spotlight
                </button>
            </div>

            <div id="empty-free-content" style="display: none; text-align: center;">
                <h3 style="color:white; margin-bottom:12px; font-size: 22px; font-weight: 800;">No new likes yet</h3>
                <p style="font-size:14px; color: rgba(255,255,255,0.8); margin-bottom: 30px; line-height: 1.5;">
                    Don't worry! Someone special is just<br>around the corner. Keep swiping!
                </p>
                <button class="btn btn-white" style="color: var(--primary-pink); font-weight: 700; width: auto; padding: 12px 40px;" onclick="switchTab('discover')">
                    Start Swiping
                </button>
            </div>
        </div>

        <div class="content-scroll" id="likes-locked-view" style="display: flex; flex-direction: column;">
            <p style="font-size: 13px; color: rgba(255,255,255,0.8); margin-bottom: 20px; text-align: center;">Upgrade to see who already liked you!</p>
            <div class="likes-grid" id="likes-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 24px;"></div>
            <button class="btn btn-white" style="color: var(--primary-pink); padding: 18px; box-shadow: 0 10px 30px rgba(0,0,0,0.2); margin-top: auto; margin-bottom: 24px;" onclick="nextScreen('app-premium')">Unlock All Likes</button>
        </div>

        <div id="likes-unlocked-view" style="display: none; flex-direction: column; flex-grow: 1; position: relative; padding: 0 20px 90px 20px;">
            <div style="text-align: center; color: rgba(255,255,255,0.8); font-size: 12px; margin-bottom: 12px;" id="likes-subtitle">
                <span id="likes-index">1</span> of <span id="likes-total">0</span>
            </div>
            <div id="likes-progress-bar" class="likes-progress-bar"></div>

            <div class="card-stack" id="likes-card-stack">
                <div class="discover-card" id="likes-card-back" style="z-index: 1;">
                    <div class="liked-you-badge">🤍 Liked You</div>
                    <div class="card-img-area">
                        <img src="" class="card-img" id="likes-img-next" alt="Next profile">
                        <div class="card-gradient"></div>
                        <div class="card-info"><div class="card-name" id="likes-name-next"></div><div class="card-dist" id="likes-dist-next"></div></div>
                    </div>
                    <div class="card-details">
                        <div class="card-bio" id="likes-bio-next"></div>
                        <div class="pill-container" id="likes-pills-next"></div>
                    </div>
                </div>

                <div class="discover-card" id="likes-card-front" style="z-index: 2;">
                    <div class="liked-you-badge">🤍 Liked You</div>
                    <div class="swipe-stamp stamp-like" id="likes-stamp-like">LIKE</div>
                    <div class="swipe-stamp stamp-nope" id="likes-stamp-nope">NOPE</div>
                    <div class="card-img-area">
                        <div class="photo-indicators" id="likes-indicators-front"></div>
                        <div class="photo-nav-left" onclick="changeLikesPhoto('prev', event)"></div>
                        <div class="photo-nav-right" onclick="changeLikesPhoto('next', event)"></div>

                        <img src="" class="card-img" id="likes-img" alt="Profile">
                        <div class="card-gradient"></div>
                        <button class="card-menu-btn" onclick="toggleMenu('likes', event)" style="top:60px;">⋮</button>
                        <div class="card-popup-menu" id="menu-likes" style="top:100px;">
                            <button class="menu-action" onclick="alertReport('likes')">🏳️ Report <span class="menu-name-placeholder"></span></button>
                            <button class="menu-action text-red" onclick="alertBlock('likes')">🚫 Block <span class="menu-name-placeholder"></span></button>
                        </div>
                        <div class="card-info">
                            <div class="card-name" id="likes-name">Name</div>
                            <div class="card-dist" id="likes-dist">📍 Distance</div>
                        </div>
                    </div>
                    <div class="card-details">
                        <div class="card-bio" id="likes-bio">Bio</div>
                        <div class="pill-container" id="likes-pills"></div>
                    </div>
                </div>
            </div>

            <div class="action-row" id="likes-action-row" style="margin-bottom: 24px;">
                <button class="circle-btn btn-nope" onclick="buttonSwipe('likes', false)">✕</button>
                <button class="circle-btn btn-like" onclick="buttonSwipe('likes', true)">🤍</button>
                <button class="circle-btn btn-undo" id="likes-btn-undo" onclick="handleUndo('likes')">↺</button>
            </div>
        </div>
    </div>

    <!-- ==================== PARTNER PROFILE MODAL ==================== -->
    <div id="partner-profile-modal" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: var(--bg-light); z-index: 9999; transform: translateY(100%); transition: transform 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); overflow-y: auto; overflow-x: hidden; scrollbar-width: none; display: flex; flex-direction: column;">
        <button onclick="closePartnerProfile()" style="position: absolute; top: 16px; left: 16px; width: 40px; height: 40px; border-radius: 50%; border: none; background: rgba(0,0,0,0.3); color: white; font-size: 20px; z-index: 50; cursor: pointer; display: flex; align-items: center; justify-content: center; backdrop-filter: blur(8px); -webkit-backdrop-filter: blur(8px);">✕</button>

        <div style="position: relative; width: 100%; height: 55%; min-height: 400px; background: #000; flex-shrink: 0;">
            <div id="p-photo-indicators" class="photo-indicators" style="top: 16px;"></div>
            <div class="photo-nav-left" onclick="prevPartnerPhoto()"></div>
            <div class="photo-nav-right" onclick="nextPartnerPhoto()"></div>
            <div id="partner-photo-slider" style="width: 100%; height: 100%;"></div>
            <div style="position: absolute; bottom: 0; left: 0; width: 100%; height: 30%; background: linear-gradient(to top, rgba(0,0,0,0.6) 0%, transparent 100%); pointer-events: none;"></div>
        </div>

        <div style="flex-grow: 1; padding: 24px; background: white; border-radius: 30px 30px 0 0; margin-top: -30px; position: relative; z-index: 11; display: flex; flex-direction: column; gap: 24px; box-shadow: 0 -4px 20px rgba(0,0,0,0.08);">
            <div>
                <h1 id="p-name-age" style="margin:0 0 10px 0; font-size: 32px; font-weight: 800; color: var(--text-dark); line-height: 1.1;"></h1>
                <div id="p-work-edu" style="color: var(--text-gray); font-size: 14px; font-weight: 500; display: flex; flex-direction: column; gap: 8px;"></div>
            </div>

            <hr style="border: none; border-top: 1px solid var(--border-color); margin: 0;">

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                <div style="background: #FFF0F6; border: 1px solid #FAD1E1; padding: 14px; border-radius: 16px;">
                    <div style="font-size: 11px; color: var(--primary-pink); font-weight: 700; text-transform: uppercase; margin-bottom: 6px; letter-spacing: 0.5px;">Looking For</div>
                    <div id="p-looking-for" style="font-size: 14px; font-weight: 600; color: var(--text-dark); display: flex; align-items: center; gap: 6px;"></div>
                </div>
                <div style="background: #F4F8FF; border: 1px solid #D6E4FF; padding: 14px; border-radius: 16px;">
                    <div style="font-size: 11px; color: #3B82F6; font-weight: 700; text-transform: uppercase; margin-bottom: 6px; letter-spacing: 0.5px;">Gender</div>
                    <div id="p-gender" style="font-size: 14px; font-weight: 600; color: var(--text-dark); display: flex; align-items: center; gap: 6px;"></div>
                </div>
            </div>

            <div>
                <div style="font-weight: 700; margin-bottom: 10px; font-size: 16px; color: var(--text-dark);">About Me</div>
                <p id="p-bio" style="font-size: 15px; line-height: 1.6; color: var(--text-gray);"></p>
            </div>

            <div>
                <div style="font-weight: 700; margin-bottom: 12px; font-size: 16px; color: var(--text-dark);">Interests</div>
                <div id="p-interests" style="display: flex; flex-wrap: wrap; gap: 8px;"></div>
            </div>

            <div style="height: 40px; flex-shrink: 0;"></div>
        </div>
    </div>

    <!-- ==================== MESSAGES LIST SCREEN ==================== -->
    <div id="app-messages" class="screen has-bottom-nav">
        <div class="content-scroll">
            <h2 id="main-msg-title" class="gradient-text" style="font-size: 24px; font-weight: 800; margin-bottom: 20px; text-align: center; display:flex; justify-content:center; align-items:center; gap:8px;">
                💬 Messages
            </h2>

            <div style="font-size: 14px; font-weight: 700; color: var(--text-dark); margin-bottom: 12px;">
                New Matches <span id="new-matches-count" style="background: var(--primary-pink); color: white; padding: 2px 8px; border-radius: 12px; font-size: 11px; margin-left: 4px; display: none;">0</span>
            </div>
            <div class="new-matches-scroll" id="new-matches-list" style="margin-bottom: 20px;"></div>

            <div style="margin-bottom: 24px; position: relative;">
                <span style="position: absolute; left: 16px; top: 50%; transform: translateY(-50%); font-size: 16px; pointer-events: none; color: #aaa;">🔍</span>
                <input type="text" id="chat-search-input" placeholder="Search in your matches..." onkeyup="filterChatList()" onfocus="this.style.borderColor='var(--primary-pink)'; this.style.backgroundColor='white';" onblur="this.style.borderColor='var(--border-color)'; this.style.backgroundColor='#f8f9fa';" style="width: 100%; padding: 14px 16px 14px 44px; border-radius: 24px; border: 1px solid var(--border-color); background: #f8f9fa; font-family: 'Inter', sans-serif; font-size: 14px; outline: none; transition: all 0.2s ease; box-sizing: border-box; box-shadow: 0 2px 8px rgba(0,0,0,0.02);">
            </div>

            <div style="display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 12px;">
                <div style="font-size: 14px; font-weight: 700; color: var(--text-dark);">All Messages</div>
            </div>

            <div id="chat-list-container" style="display: flex; flex-direction: column; gap: 8px;">
                <div style="text-align: center; color: var(--text-light); margin-top: 40px; font-size: 14px;">
                    No messages yet.<br>Start a conversation with your matches!
                </div>
            </div>
        </div>
    </div>

    <!-- ==================== SAFETY MODALS ==================== -->
    <div class="modal-overlay" id="report-modal" style="z-index: 10000;">
        <div class="modal-content" style="text-align: left; padding: 24px; border-radius: 24px; max-width: 400px;">
            <button onclick="closeReportModal()" style="position:absolute; top:16px; right:16px; background:var(--bg-light); border:none; width:32px; height:32px; border-radius:50%; font-size:16px; cursor:pointer;">✕</button>

            <h2 style="font-size: 20px; font-weight: 800; color: var(--text-dark); margin-bottom: 8px;">🏳️ Report User</h2>
            <p style="font-size: 13px; color: var(--text-gray); margin-bottom: 20px;">This report is anonymous. Help us keep AURI safe.</p>

            <label style="font-size: 14px; font-weight: 700; margin-bottom: 12px; display: block;">Reason for reporting:</label>
            <div id="report-reason-list" style="display: flex; flex-direction: column; gap: 8px; margin-bottom: 20px;">
                <div class="radio-item" onclick="selectReportReason(this)" style="padding: 12px; border: 1px solid var(--border-color); border-radius: 12px; cursor: pointer; font-size: 14px;">Inappropriate Content</div>
                <div class="radio-item" onclick="selectReportReason(this)" style="padding: 12px; border: 1px solid var(--border-color); border-radius: 12px; cursor: pointer; font-size: 14px;">Fake Profile / Spam</div>
                <div class="radio-item" onclick="selectReportReason(this)" style="padding: 12px; border: 1px solid var(--border-color); border-radius: 12px; cursor: pointer; font-size: 14px;">Abusive Behavior</div>
            </div>

            <div class="form-group" style="margin-bottom: 24px;">
                <label class="form-label">Additional Comments</label>
                <textarea id="report-details-input" class="input-box" rows="3" placeholder="Tell us more (Optional)..." style="font-size: 13px;"></textarea>
            </div>

            <button class="btn btn-primary" style="width: 100%; border-radius: 20px; padding: 14px;" onclick="submitReport()">Submit Report</button>
        </div>
    </div>

    <div class="modal-overlay" id="block-confirm-modal" style="z-index: 10001;">
        <div class="modal-content" style="text-align: center; padding: 32px 24px; border-radius: 28px; max-width: 340px;">
            <div style="font-size: 48px; margin-bottom: 16px;">🛡️</div>
            <h2 style="font-size: 20px; font-weight: 800; color: var(--text-dark); margin-bottom: 12px;">Block User?</h2>
            <p style="font-size: 14px; color: var(--text-gray); line-height: 1.5; margin-bottom: 24px;">
                You will no longer receive messages from them, and they won't see your profile in Discover.
            </p>

            <div style="display: flex; flex-direction: column; gap: 12px;">
                <button class="btn btn-primary" style="background: #e11d48; border: none; width: 100%; border-radius: 20px; padding: 14px; font-weight: 700;" onclick="submitBlock()">Yes, Block Them</button>
                <button style="background: none; border: none; color: var(--text-gray); font-weight: 600; cursor: pointer; padding: 8px;" onclick="closeBlockModal()">Cancel</button>
            </div>
        </div>
    </div>

    <!-- ==================== CHAT ROOM SCREEN ==================== -->
    <div id="app-chat" class="screen">
        <div class="chat-header" style="padding: 10px 15px;">
            <div style="display: flex; align-items: center; flex: 1; gap: 4px;">
                <button class="back-btn" onclick="backFromChat()" style="font-size:22px; color:var(--text-dark); padding: 8px;">←</button>

                <div class="chat-header-info" onclick="viewPartnerProfile()" style="cursor: pointer; display: flex; align-items: center; gap: 10px; flex: 1;">
                    <div style="position: relative; width: 40px; height: 40px; flex-shrink: 0;">
                        <img src="" id="chat-header-img" class="chat-header-avatar" alt="Partner" style="width: 100%; height: 100%; margin: 0; border: 1px solid #f0f0f0;">
                        <div id="chat-header-online-dot" style="position: absolute; bottom: 0; right: 0; width: 12px; height: 12px; background: #cbd5e1; border: 2px solid white; border-radius: 50%;"></div>
                    </div>

                    <div style="text-align: left;">
                        <div style="font-weight: 700; font-size: 15px; color: var(--text-dark); line-height: 1.2;" id="chat-header-name">Name</div>
                        <div id="chat-header-status-text" style="font-size: 12px; color: var(--text-gray); font-weight: 400;">Offline</div>
                    </div>
                </div>
            </div>

            <button onclick="toggleChatMenu(event)" style="background:none; border:none; font-size:22px; color:var(--text-gray); cursor:pointer; padding:10px;">⋮</button>

            <div class="chat-popup-menu" id="menu-chat" style="top: 55px; right: 15px;">
                <button class="menu-action" onclick="alertReport('chat')">🏳️ Report <span id="chat-menu-report-name"></span></button>
                <button id="btn-chat-block-toggle" class="menu-action text-red" onclick="handleBlockToggle()">🚫 Block <span id="chat-menu-block-name"></span></button>
            </div>
        </div>

        <div class="chat-body" id="chat-body"></div>

        <div id="chat-block-notice" style="display: none; padding: 16px; text-align: center; background: #f8f9fa; color: #666; font-size: 13px; font-weight: 600; border-top: 1px solid #eee;">
            You can no longer send messages to this user.
        </div>

        <div class="chat-footer" id="chat-input-area">
            <button onclick="document.getElementById('chat-img-upload').click()" style="background:none; border:none; font-size:20px; cursor:pointer; padding: 0 10px; color: var(--text-gray);">
                <svg viewBox="0 0 24 24" width="24" height="24" stroke="currentColor" stroke-width="2" fill="none" stroke-linecap="round" stroke-linejoin="round"><path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"></path></svg>
            </button>
            <input type="file" id="chat-img-upload" accept="image/jpeg,image/png,image/webp,image/gif" style="display:none;" onchange="sendChatImage(this)">

            <input type="text" id="chat-input-field" class="chat-input" placeholder="Type a message..." onkeypress="handleChatKeyPress(event)">
            <button class="chat-send-btn" onclick="sendMessage()">
                <svg viewBox="0 0 24 24"><path d="M22 2L11 13M22 2L15 22L11 13M11 13L2 9L22 2"/></svg>
            </button>
        </div>
    </div>

    <!-- ==================== PROFILE SCREEN ==================== -->
    <div id="app-profile" class="screen has-bottom-nav">
        <div class="header" style="justify-content: space-between; padding: 16px 20px;">
            <div style="margin:0; font-size: 24px; font-weight: 700;" class="gradient-text">Profile</div>
            <div style="display: flex; gap: 16px; font-size: 20px; color: var(--text-dark);">
                <span style="cursor:pointer;" onclick="switchTab('settings')">⚙️</span>
                <span style="cursor:pointer;" onclick="logout()">[→</span>
            </div>
        </div>
        <div class="content-scroll" style="padding-top: 0;">
            <div style="position: relative; height: 320px;">
                <div class="photo-indicators" id="profile-indicators"></div>
                <img src="https://images.unsplash.com/photo-1517841905240-472988babdf9?w=500&q=80" class="profile-img-lg" id="main-profile-img" alt="My Profile">
                <div class="photo-nav-left" onclick="changeProfilePhoto('prev', event)"></div>
                <div class="photo-nav-right" onclick="changeProfilePhoto('next', event)"></div>
            </div>

            <div class="profile-card-inner">
                <div class="cam-btn" style="z-index: 10;" onclick="switchTab('settings'); switchSettingsTab('edit-profile');">📷</div>
                <div class="profile-name"><span id="prof-name-text">User, 0</span> <div class="edit-pill" onclick="switchTab('settings'); switchSettingsTab('edit-profile');">✏️ Edit</div></div>
                <div style="font-size: 14px; font-weight: 600; margin-bottom: 4px;">About</div>
                <p id="prof-about-text" style="font-size: 14px; color: var(--text-gray); margin-bottom: 16px;">No bio yet</p>
            </div>

            <div class="stats-row">
                <div class="stat-box" style="cursor:pointer;" onclick="handleLikesClick()">
                    <div class="stat-num" id="stat-likes-count">0</div>
                    <div class="stat-label">Likes</div>
                </div>
                <div class="stat-box" style="cursor:pointer;" onclick="switchTab('messages')">
                    <div class="stat-num" id="stat-matches-count">0</div>
                    <div class="stat-label">Matches</div>
                </div>
                <div class="stat-box" style="cursor:pointer;" onclick="switchTab('messages')">
                    <div class="stat-num" id="stat-chats-count">0</div>
                    <div class="stat-label">Chats</div>
                </div>
            </div>

            <div id="promo-banner-free" style="background: linear-gradient(135deg, #B258F4 0%, #F361A6 100%); border-radius: 16px; padding: 20px; color: white; cursor: pointer; position: relative;" onclick="nextScreen('app-premium')">
                <h3 style="font-size:20px; margin-bottom:16px; font-weight:700;">👑 Upgrade to Premium</h3>
                <ul style="list-style:none; font-size:13px; line-height:2; margin-bottom:20px;">
                    <li>👁️ See who likes you</li>
                    <li>👑 Undo accidental swipes</li>
                    <li>🤍 Unlimited likes &amp; more</li>
                </ul>
                <button style="background:white; color:var(--primary-pink); width:100%; padding:14px; border-radius:24px; font-weight:700; border:none; cursor: pointer;">See All Features</button>
            </div>

            <div id="promo-banner-premium" style="display:none; background: linear-gradient(135deg, #FFB800 0%, #FF8A00 100%); border-radius: 16px; padding: 20px; color: white; position: relative;">
                <div style="display:flex; justify-content:space-between; align-items:center;">
                    <h3 style="font-size:18px; margin-bottom:8px;">👑 Premium Member</h3>
                    <span style="font-size:10px; background:white; color:#FF8A00; padding:4px 8px; border-radius:12px; font-weight:800; text-transform:uppercase;">Active</span>
                </div>
                <p style="font-size:12px; margin-bottom:16px;">You're enjoying all premium features! Thank you for your support.</p>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                    <div style="background:rgba(255,255,255,0.2); padding:10px; border-radius:12px; font-size:11px; font-weight:600; text-align: center;">👁️ See Who Likes You</div>
                    <div style="background:rgba(255,255,255,0.2); padding:10px; border-radius:12px; font-size:11px; font-weight:600; text-align: center;">👑 Undo Swipes</div>
                </div>
            </div>
        </div>
    </div>

    <!-- ==================== SETTINGS SCREEN ==================== -->
    <div id="app-settings" class="screen">
        <div class="header" style="padding: 16px 20px; background: white; margin-bottom: 0;">
            <button class="back-btn" onclick="switchTab('profile')" style="font-size:16px; font-weight: 700; color: var(--text-dark);">← Settings</button>
        </div>
        <div class="content-scroll" style="background: var(--app-bg);">
            <div class="settings-nav-card">
                <div class="settings-nav-item active" id="menu-edit-profile" onclick="switchSettingsTab('edit-profile')"><span>👤 Edit Profile</span><span>&gt;</span></div>
                <div class="settings-nav-item" id="menu-discovery" onclick="switchSettingsTab('discovery')"><span>🤍 Discovery</span><span>&gt;</span></div>
                <div class="settings-nav-item" id="menu-notifications" onclick="switchSettingsTab('notifications')"><span>🔔 Notifications</span><span>&gt;</span></div>
                <div class="settings-nav-item" id="menu-safety" onclick="switchSettingsTab('safety')"><span>🛡️ Safety &amp; Privacy</span><span>&gt;</span></div>
                <div class="settings-nav-item" id="menu-help" onclick="switchSettingsTab('help')"><span>❓ Help &amp; Support</span><span>&gt;</span></div>
            </div>

            <div id="set-edit-profile" class="settings-content-card active">
                <div class="settings-title" style="text-align: center; color: var(--primary-pink); font-size: 20px; margin-bottom: 24px;">✏️ Edit Profile</div>

                <div class="form-group">
                    <label class="form-label">Profile Photos (Max 6)</label>
                    <p style="font-size: 12px; color: var(--text-gray); margin-bottom: 12px;">Tap a frame to add or change a photo (First is main)</p>
                    <div class="photo-grid">
                        <div class="photo-upload main" onclick="document.getElementById('edit-photo-1').click()">
                            <div class="upload-content">↑<br>Main</div>
                            <img class="photo-img" id="edit-preview-1" alt="Edit Photo 1" style="pointer-events: none; opacity: 0;">
                            <input type="file" id="edit-photo-1" style="display:none;" accept="image/*" onclick="event.stopPropagation(); this.value=null;" onchange="previewEditPhotoGrid(this, 'edit-preview-1')">
                        </div>
                        <div class="photo-upload" onclick="document.getElementById('edit-photo-2').click()">
                            <div class="upload-content">↑<br>2</div>
                            <img class="photo-img" id="edit-preview-2" alt="Edit Photo 2" style="pointer-events: none; opacity: 0;">
                            <input type="file" id="edit-photo-2" style="display:none;" accept="image/*" onclick="event.stopPropagation(); this.value=null;" onchange="previewEditPhotoGrid(this, 'edit-preview-2')">
                        </div>
                        <div class="photo-upload" onclick="document.getElementById('edit-photo-3').click()">
                            <div class="upload-content">↑<br>3</div>
                            <img class="photo-img" id="edit-preview-3" alt="Edit Photo 3" style="pointer-events: none; opacity: 0;">
                            <input type="file" id="edit-photo-3" style="display:none;" accept="image/*" onclick="event.stopPropagation(); this.value=null;" onchange="previewEditPhotoGrid(this, 'edit-preview-3')">
                        </div>
                        <div class="photo-upload" onclick="document.getElementById('edit-photo-4').click()">
                            <div class="upload-content">↑<br>4</div>
                            <img class="photo-img" id="edit-preview-4" alt="Edit Photo 4" style="pointer-events: none; opacity: 0;">
                            <input type="file" id="edit-photo-4" style="display:none;" accept="image/*" onclick="event.stopPropagation(); this.value=null;" onchange="previewEditPhotoGrid(this, 'edit-preview-4')">
                        </div>
                        <div class="photo-upload" onclick="document.getElementById('edit-photo-5').click()">
                            <div class="upload-content">↑<br>5</div>
                            <img class="photo-img" id="edit-preview-5" alt="Edit Photo 5" style="pointer-events: none; opacity: 0;">
                            <input type="file" id="edit-photo-5" style="display:none;" accept="image/*" onclick="event.stopPropagation(); this.value=null;" onchange="previewEditPhotoGrid(this, 'edit-preview-5')">
                        </div>
                        <div class="photo-upload" onclick="document.getElementById('edit-photo-6').click()">
                            <div class="upload-content">↑<br>6</div>
                            <img class="photo-img" id="edit-preview-6" alt="Edit Photo 6" style="pointer-events: none; opacity: 0;">
                            <input type="file" id="edit-photo-6" style="display:none;" accept="image/*" onclick="event.stopPropagation(); this.value=null;" onchange="previewEditPhotoGrid(this, 'edit-preview-6')">
                        </div>
                    </div>
                </div>

                <div class="form-group"><label class="form-label">Display Name</label><input type="text" id="edit-dname-input" class="input-box" placeholder="Your display name"></div>
                <div class="form-group"><label class="form-label">About Me</label><textarea id="edit-about-input" class="input-box" rows="3" placeholder="Tell us about yourself..."></textarea></div>
                <div class="form-group"><label class="form-label">Job Title</label><input type="text" id="edit-job-input" class="input-box" placeholder="e.g. Software Engineer"></div>
                <div class="form-group"><label class="form-label">Education</label><input type="text" id="edit-edu-input" class="input-box" placeholder="e.g. Chulalongkorn University"></div>

                <div class="form-group">
                    <label class="form-label">My Gender</label>
                    <div class="selection-list" id="edit-my-gender-list" style="display: flex; flex-direction: column; gap: 8px;">
                        <div class="select-item" onclick="selectEditItem(this, 'edit-my-gender-list')">Male</div>
                        <div class="select-item" onclick="selectEditItem(this, 'edit-my-gender-list')">Female</div>
                        <div class="select-item" onclick="selectEditItem(this, 'edit-my-gender-list')">Non-Binary</div>
                        <div class="select-item" onclick="selectEditItem(this, 'edit-my-gender-list')">Other</div>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Show Me</label>
                    <div class="selection-list" id="edit-pref-show-list" style="display: flex; flex-direction: column; gap: 8px;">
                        <div class="select-item" onclick="selectEditItem(this, 'edit-pref-show-list')">Men</div>
                        <div class="select-item" onclick="selectEditItem(this, 'edit-pref-show-list')">Women</div>
                        <div class="select-item" onclick="selectEditItem(this, 'edit-pref-show-list')">Everyone</div>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Looking For</label>
                    <div class="selection-list" id="edit-looking-for-list" style="display: flex; flex-direction: column; gap: 8px;">
                        <div class="select-item" data-value="Long-term relationship" onclick="selectEditItem(this, 'edit-looking-for-list')" style="justify-content: flex-start; padding: 12px 16px;"><span style="margin-right: 12px; font-size: 18px;">🤍</span> Long-term relationship</div>
                        <div class="select-item" data-value="Something casual" onclick="selectEditItem(this, 'edit-looking-for-list')" style="justify-content: flex-start; padding: 12px 16px;"><span style="margin-right: 12px; font-size: 18px;">☕</span> Something casual</div>
                        <div class="select-item" data-value="New friends" onclick="selectEditItem(this, 'edit-looking-for-list')" style="justify-content: flex-start; padding: 12px 16px;"><span style="margin-right: 12px; font-size: 18px;">👋</span> New friends</div>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Interests</label>
                    <p style="font-size: 12px; color: var(--text-gray); margin-bottom: 8px;">Select between 3 and 5 interests</p>
                    <div class="interests-grid" id="edit-interests-container">
                        <div class="interest-pill" onclick="toggleEditInterest(this)">Travel</div>
                        <div class="interest-pill" onclick="toggleEditInterest(this)">Photography</div>
                        <div class="interest-pill" onclick="toggleEditInterest(this)">Hiking</div>
                        <div class="interest-pill" onclick="toggleEditInterest(this)">Coffee</div>
                        <div class="interest-pill" onclick="toggleEditInterest(this)">Music</div>
                        <div class="interest-pill" onclick="toggleEditInterest(this)">Art</div>
                        <div class="interest-pill" onclick="toggleEditInterest(this)">Sports</div>
                        <div class="interest-pill" onclick="toggleEditInterest(this)">Cooking</div>
                        <div class="interest-pill" onclick="toggleEditInterest(this)">Reading</div>
                        <div class="interest-pill" onclick="toggleEditInterest(this)">Yoga</div>
                        <div class="interest-pill" onclick="toggleEditInterest(this)">Gaming</div>
                        <div class="interest-pill" onclick="toggleEditInterest(this)">Fitness</div>
                        <div class="interest-pill" onclick="toggleEditInterest(this)">Movies</div>
                        <div class="interest-pill" onclick="toggleEditInterest(this)">Fashion</div>
                        <div class="interest-pill" onclick="toggleEditInterest(this)">Food</div>
                        <div class="interest-pill" onclick="toggleEditInterest(this)">Tech</div>
                        <div class="interest-pill" onclick="toggleEditInterest(this)">Design</div>
                    </div>
                </div>

                <button class="btn btn-primary" style="padding: 16px; width: 100%; margin-top: 16px; border-radius: 30px; font-weight: 700; font-size: 16px; box-shadow: 0 4px 12px rgba(243, 97, 166, 0.3);" onclick="saveProfile()">Save Changes</button>
            </div>

            <div id="set-discovery" class="settings-content-card">
                <div class="settings-title">Discovery Settings</div>

                <div class="form-group">
                    <div style="display:flex; justify-content:space-between; margin-bottom:8px;">
                        <label class="form-label" style="margin:0;">Age range: <span id="settings-age-val">18 - 35</span></label>
                    </div>
                    <input type="range" id="edit-age-slider" class="range-slider" min="18" max="120" value="35" oninput="document.getElementById('settings-age-val').innerText = '18 - ' + this.value">
                </div>

                <div class="form-group">
                    <div style="display:flex; justify-content:space-between; margin-bottom:8px;">
                        <label class="form-label" style="margin:0;">Maximum distance: <span id="settings-dist-val">50 km</span></label>
                    </div>
                    <input type="range" id="edit-dist-slider" class="range-slider" min="1" max="100" value="50" oninput="document.getElementById('settings-dist-val').innerText = this.value + ' km'">
                </div>

                <button class="btn btn-primary" style="padding: 14px; margin-top: 16px;" onclick="saveDiscoverySettings()">Save Preferences</button>
            </div>

            <div id="set-notifications" class="settings-content-card">
                <div class="settings-title">Notification Settings</div>
                <div class="setting-toggle-row">
                    <div><div class="setting-toggle-info">Push Notifications</div><div class="setting-toggle-sub">Receive push notifications on your device</div></div>
                    <label class="switch"><input type="checkbox" checked><span class="slider-toggle"></span></label>
                </div>
                <div class="setting-toggle-row" style="border-bottom:none;">
                    <div><div class="setting-toggle-info">New Matches</div><div class="setting-toggle-sub">When you get a new match</div></div>
                    <label class="switch"><input type="checkbox" checked><span class="slider-toggle"></span></label>
                </div>
            </div>

            <div id="set-safety" class="settings-content-card">
                <div class="settings-title">Safety &amp; Privacy</div>
                <div class="setting-toggle-row" style="cursor:pointer;" onclick="showBlockedUsers()">
                    <div class="setting-toggle-info">Blocked Users</div>
                    <div style="font-size:12px; color:var(--text-gray); display:flex; align-items:center; gap:8px;">
                        <span id="blocked-users-count" style="background:var(--bg-light); padding:2px 8px; border-radius:10px;">0</span> &gt;
                    </div>
                </div>
                <div class="settings-title" style="font-size:16px; margin-top:24px;">Account Settings</div>
                <div class="danger-btn btn-orange" onclick="alert('Account deactivation is simulated in this academic prototype.')">Deactivate Account</div>
                <div class="danger-btn btn-red" onclick="alert('Permanent account deletion is simulated in this academic prototype.')">Delete Account</div>
            </div>

            <div id="set-help" class="settings-content-card">
                <div class="settings-title">Help &amp; Support</div>
                <div class="setting-toggle-row" style="cursor:pointer;" onclick="alert('AURI FAQ: Use Discover to swipe, Chat to message mutual matches, and Report/Block for safety.')"><div class="setting-toggle-info">FAQ</div><div style="font-size:14px; color:var(--text-light);">&gt;</div></div>
                <div class="setting-toggle-row" style="cursor:pointer; border-bottom:none;" onclick="alert('For moderation reports, use the Report menu on any profile or chat screen.')"><div class="setting-toggle-info">Contact Support</div><div style="font-size:14px; color:var(--text-light);">&gt;</div></div>
                <div class="settings-title" style="font-size:16px; margin-top:24px; color:var(--primary-purple); display:flex; align-items:center; gap:8px;">🔗 Share &amp; Success Stories</div>
                <div class="share-btn share-red"><div class="icon-box">⭐</div><div class="text-area"><h4>Share Success Story ✨</h4><p>Found your match? Share your story!</p></div></div>
            </div>

            <button class="btn btn-light" style="color: #E11D48; font-weight: 700; border: none; box-shadow: 0 2px 8px rgba(0,0,0,0.05); margin-top:auto;" onclick="logout()">[→ Log Out</button>
        </div>
    </div>

    <!-- ==================== PREMIUM SCREEN ==================== -->
    <div id="app-premium" class="screen premium-bg">
        <div class="content-scroll">
            <div class="header"><button class="back-btn" style="color:white;" onclick="backFromPremium()">← Back</button></div>
            <div style="text-align: center; margin-bottom: 32px;">
                <div style="font-size: 48px; margin-bottom: 8px;">👑</div>
                <h2 style="font-size: 28px; font-weight: 800; margin-bottom: 8px;">Upgrade to Premium</h2>
                <p style="font-size: 14px; opacity: 0.9;">Unlock all features and find love faster</p>
            </div>

            <div class="premium-perks">
                <div class="perk-row">👁️ See who likes you <span style="background: white; color: var(--primary-pink); font-size: 9px; padding: 2px 6px; border-radius: 8px; font-weight: 700; margin-left: auto;">NEW</span></div>
                <div class="perk-row">🤍 Unlimited likes</div>
                <div class="perk-row">👑 Undo accidental swipes</div>
            </div>

            <h3 style="text-align: center; font-size: 16px; margin-bottom: 16px;">Choose Your Plan</h3>
            <div class="plan-card active" onclick="document.querySelectorAll('.plan-card').forEach(e=>e.classList.remove('active')); this.classList.add('active');">
                <div class="plan-popular">Most Popular</div>
                <div><div style="font-size:16px; font-weight:700; margin-bottom:4px;">1 Month</div><div style="font-size:12px; color:var(--text-gray);">฿399/month (Simulated)</div></div>
                <div class="plan-price">฿399</div>
            </div>

            <button class="btn btn-white" style="margin-top: 16px; color: var(--primary-purple); padding:18px;" onclick="upgradePremium()">Select Plan &amp; Upgrade</button>
            <p style="text-align: center; font-size: 12px; opacity: 0.8; margin-top: 24px; cursor:pointer; text-decoration: underline;" onclick="backFromPremium()">Continue with Free Version</p>
        </div>
    </div>

    <!-- ==================== BOTTOM NAVIGATION ==================== -->
    <nav class="bottom-nav" id="app-bottom-nav">
        <div class="nav-item active" id="nav-discover" onclick="switchTab('discover')">
            <svg viewBox="0 0 24 24"><path d="M12 2L15 9L22 12L15 15L12 22L9 15L2 12L9 9L12 2Z"/></svg>
            <span>Discover</span>
        </div>
        <div class="nav-item" id="nav-likes" onclick="switchTab('likes')">
            <div class="nav-icon-wrapper">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path></svg>
                <span class="nav-dot" id="dot-likes"></span>
            </div>
            <span>Likes</span>
        </div>
        <div class="nav-item" id="nav-messages" onclick="switchTab('messages')">
            <div class="nav-icon-wrapper">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
                <span class="nav-dot" id="dot-chat"></span>
            </div>
            <span>Chat</span>
        </div>
        <div class="nav-item" id="nav-profile" onclick="switchTab('profile')">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
            <span>Profile</span>
        </div>
    </nav>

    <!-- ==================== OVERLAYS & SUBPAGES ==================== -->
    <div class="modal-overlay" id="upsell-modal">
        <div class="modal-content">
            <button onclick="closeUpsell()" style="position:absolute; top:16px; right:16px; background:var(--bg-light); border:none; width:32px; height:32px; border-radius:50%; font-size:16px; cursor:pointer;">✕</button>
            <div style="width: 64px; height: 64px; background: linear-gradient(135deg, #FFB800, #FF8A00); border-radius: 50%; display: flex; justify-content: center; align-items: center; color: white; font-size: 32px; margin: 0 auto 16px auto; box-shadow: 0 4px 16px rgba(255, 138, 0, 0.3);">✨</div>
            <h2 style="font-size: 22px; font-weight: 800; color: var(--text-dark); margin-bottom: 8px;">See Who Likes You</h2>
            <p style="font-size: 13px; color: var(--text-gray); margin-bottom: 24px;">Upgrade to Premium to see everyone who liked your profile and match instantly!</p>

            <ul style="list-style: none; text-align: left; font-size: 13px; margin-bottom: 24px; font-weight: 500; display:flex; flex-direction:column; gap:12px;">
                <li style="display:flex; align-items:center; gap:12px;"><div style="background:var(--primary-purple); color:white; width:24px; height:24px; border-radius:50%; display:flex; justify-content:center; align-items:center; font-size:12px;">🤍</div> See who likes you instantly</li>
                <li style="display:flex; align-items:center; gap:12px;"><div style="background:var(--primary-purple); color:white; width:24px; height:24px; border-radius:50%; display:flex; justify-content:center; align-items:center; font-size:12px;">🤍</div> Unlimited likes</li>
                <li style="display:flex; align-items:center; gap:12px;"><div style="background:var(--primary-purple); color:white; width:24px; height:24px; border-radius:50%; display:flex; justify-content:center; align-items:center; font-size:12px;">👑</div> Priority profile visibility</li>
            </ul>

            <button class="btn btn-primary" onclick="closeUpsell(); nextScreen('app-premium');">👑 Upgrade to Premium</button>
            <p style="font-size: 12px; color: var(--text-light); margin-top: 16px;">Starting from ฿399/month</p>
        </div>
    </div>

    <div class="modal-overlay" id="match-modal">
        <div class="modal-content">
            <button onclick="closeMatchModal()" style="position:absolute; top:16px; right:16px; background:var(--bg-light); border:none; width:32px; height:32px; border-radius:50%; font-size:16px; cursor:pointer; z-index:10;">✕</button>
            <div style="background: var(--gradient-btn); color: white; display: inline-block; padding: 6px 20px; border-radius: 20px; font-size: 13px; font-weight: 700; margin-bottom: 20px; box-shadow: 0 4px 12px rgba(243, 97, 166, 0.3);">✨ It's a Match! ✨</div>
            <h2 style="font-size: 22px; font-weight: 800; color: var(--primary-pink); margin-bottom: 8px;">You and <span id="match-name-popup">Someone</span> liked each other!</h2>
            <p style="font-size: 14px; color: var(--text-gray);">Start a conversation now! 💬</p>

            <div class="match-avatars">
                <img id="match-my-avatar" src="https://images.unsplash.com/photo-1517841905240-472988babdf9?w=150&q=80" class="m-avatar" alt="You">
                <img src="" class="m-avatar" id="match-img-popup" alt="Match">
                <div class="m-heart">🤍</div>
            </div>

            <div style="background: #FFF0F6; border: 1px solid #F361A6; border-radius: 16px; padding: 16px; margin-bottom: 24px; text-align: left;">
                <h4 style="color: #E11D48; font-size: 14px; margin-bottom: 6px;">⚠️ Time-Limited Match</h4>
                <p style="font-size: 12px; color: var(--text-gray); margin-bottom: 12px; line-height:1.4;">Start chatting within 24 hours or this match will automatically expire!</p>
                <div style="background: white; border-radius: 12px; padding: 12px; text-align: center; color: #E11D48; font-size: 24px; font-weight: 800; display: flex; justify-content: center; gap: 8px; align-items: baseline;">
                    <div>23 <span style="font-size: 10px; color: var(--text-light); text-transform: uppercase;">hr</span></div> :
                    <div>59 <span style="font-size: 10px; color: var(--text-light); text-transform: uppercase;">min</span></div> :
                    <div id="sec-timer">12</div><span style="font-size: 10px; color: var(--text-light); text-transform: uppercase;">sec</span>
                </div>
            </div>

            <button class="btn btn-primary" onclick="closeMatchModal(); switchTab('messages');">💬 Start Chatting Now</button>
            <button class="btn btn-white" style="margin-top: 8px;" onclick="closeMatchModal()">Maybe Later</button>
        </div>
    </div>

    <div id="blocked-users-subpage" class="discover-subpage">
        <div class="subpage-header" style="display: flex; align-items: center; padding: 10px 15px;">
            <div onclick="closeBlockedList()" style="cursor:pointer; font-size: 24px; font-weight: bold; color: var(--text-dark); padding-right: 15px;">←</div>
            <h2 class="subpage-title" style="flex: 1; text-align: center; margin-right: 30px;">Blocked Users</h2>
        </div>
        <div class="subpage-content" id="blocked-list-container"></div>
    </div>

    <div id="liked-me-subpage" class="discover-subpage">
        <div class="subpage-header" style="display: flex; align-items: center; padding: 10px 15px;">
            <div onclick="document.getElementById('liked-me-subpage').classList.remove('active')" style="cursor:pointer; font-size: 24px; font-weight: bold; color: var(--text-dark); padding-right: 15px;">←</div>
            <h2 class="subpage-title" style="flex: 1; text-align: center; margin-right: 30px;">Who Liked You</h2>
        </div>
        <div class="subpage-content" id="liked-me-list-container"></div>
    </div>

</div>

<script>
    window.AURI_SESSION_ACTIVE = <?= $isSessionActive ? 'true' : 'false' ?>;
    window.AURI_CSRF_TOKEN = <?= json_encode($csrfToken, JSON_UNESCAPED_SLASHES) ?>;
</script>
<script src="assets/js/app.js"></script>
</body>
</html>
