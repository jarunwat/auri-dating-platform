/**
 * AURI Dating Platform — Client Application Logic
 * Handles onboarding, discovery card swiping, likes, real-time polling chat,
 * profile/discovery settings, safety controls (report/block/unblock), and geolocation.
 */

'use strict';

const DEFAULT_AVATAR = 'https://images.unsplash.com/photo-1517841905240-472988babdf9?w=500&q=80';

// ============================================================================
// Security & Sanitization Helpers
// ============================================================================

function escapeHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function safeImageUrl(url) {
    const raw = String(url ?? '').trim();
    if (!raw) return DEFAULT_AVATAR;
    if (
        /^https?:\/\//i.test(raw) ||
        /^uploads\/chat\/[a-zA-Z0-9_.-]+$/i.test(raw) ||
        /^data:image\/(jpeg|jpg|png|webp|gif);base64,[A-Za-z0-9+/=\s]+$/i.test(raw)
    ) {
        return raw;
    }
    return DEFAULT_AVATAR;
}

// ============================================================================
// Application State
// ============================================================================

function getCsrfHeaders(extraHeaders = {}) {
    return Object.assign(
        { 'X-CSRF-Token': window.AURI_CSRF_TOKEN || '' },
        extraHeaders
    );
}

let pendingSignupOtp = '';
let currentLiveLikes = 0;
let currentLiveChats = 0;
let notificationPollInterval = null;

let myProfilePhotos = [];
let myProfilePhotoIdx = 0;
let currentDiscoverPhotoIdx = 0;
let currentLikesPhotoIdx = 0;

let selectedInterestsCount = 0;
let currentEditInterests = 0;
let uploadedPhotoCount = 0;

let isPremium = false;
let prevAppScreen = 'app-discover';
let matchTimerInterval = null;

let discoverData = [];
let likesData = [];
let discIdx = 0;
let likeIdx = 0;
let lastSwiped = { mode: null, idx: 0 };

let currentMatchId = 0;
let currentChatUser = '';
let currentPartnerId = 0;
let currentChatTargetId = 0;
let chatRefreshInterval = null;

let partnerPhotos = [];
let currentPartnerPhotoIndex = 0;

let currentReportTargetId = null;
let currentReportMode = null;
let currentBlockTargetId = null;
let currentBlockMode = null;

// Safe lookup maps to avoid injecting untrusted strings into inline onclick attributes
const chatRoomRegistry = new Map();
const likedUserRegistry = new Map();

// ============================================================================
// Bootstrap & Session Hydration
// ============================================================================

document.addEventListener('DOMContentLoaded', () => {
    initDateSelects();
    initAuthListeners();
    initGlobalClickDismiss();

    if (window.AURI_SESSION_ACTIVE) {
        hydrateAuthenticatedSession();
    }
});

function initAuthListeners() {
    const aboutInput = document.getElementById('about-me-input');
    if (aboutInput) {
        aboutInput.addEventListener('input', function () {
            document.getElementById('about-char-count').innerText = this.value.length + '/500';
            if (this.value.trim().length > 0) {
                document.getElementById('about-error').style.display = 'none';
            }
        });
    }

    const uploadBox = document.getElementById('uploadBox');
    const idUploadInput = document.getElementById('id-upload');
    const idPreviewImage = document.getElementById('idPreviewImage');
    const takePhotoBtn = document.getElementById('takePhotoBtn');
    const idContinueBtn = document.getElementById('idContinueBtn');

    if (uploadBox && idUploadInput) {
        uploadBox.addEventListener('click', () => idUploadInput.click());
    }
    if (takePhotoBtn && idUploadInput) {
        takePhotoBtn.addEventListener('click', () => idUploadInput.click());
    }
    if (idUploadInput) {
        idUploadInput.addEventListener('change', (event) => {
            const file = event.target.files[0];
            if (file && file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = (e) => {
                    idPreviewImage.src = e.target.result;
                    uploadBox.classList.add('has-image');
                    takePhotoBtn.style.display = 'none';
                    idContinueBtn.style.display = 'block';
                };
                reader.readAsDataURL(file);
            }
        });
    }
}

function initGlobalClickDismiss() {
    document.addEventListener('click', (e) => {
        if (!e.target.closest('.card-menu-btn') && !e.target.closest('.chat-header')) {
            ['menu-discover', 'menu-likes', 'menu-chat'].forEach((id) => {
                const el = document.getElementById(id);
                if (el) el.classList.remove('show');
            });
        }
    });
}

async function hydrateAuthenticatedSession() {
    try {
        const res = await fetch('api/profile.php');
        if (!res.ok) return;
        const result = await res.json();
        if (result.status !== 'success') return;

        const u = result.data;
        isPremium = Number(result.is_premium) === 1;
        syncPremiumBanners();

        const ageStr = u.age ? `, ${u.age}` : '';
        document.getElementById('prof-name-text').innerText = `${u.display_name || 'User'}${ageStr}`;
        document.getElementById('prof-about-text').innerText = u.bio || 'No bio yet';

        if (u.photos && u.photos.length > 0) {
            myProfilePhotos = u.photos;
            myProfilePhotoIdx = 0;
            renderProfilePhotos();
            syncUserAvatars(u.photos[0]);
        }

        enterMainApp();
    } catch (e) {
        console.error('Session hydration failed:', e);
    }
}

function enterMainApp() {
    document.querySelectorAll('.screen').forEach((s) => s.classList.remove('active', 'exit'));
    document.getElementById('app-discover').classList.add('active');
    document.getElementById('app-bottom-nav').classList.add('active');
    document.querySelectorAll('.nav-item').forEach((n) => n.classList.remove('active'));
    document.getElementById('nav-discover').classList.add('active');

    requestUserLocation();
    fetchProfilesFromDB();
    fetchLikesFromDB();
    fetchChatListFromDB();
    fetchBlockedCount();
    fetchUserStats();
    loadExistingProfileData();
    startNotificationPolling();
}

function syncPremiumBanners() {
    const freeBanner = document.getElementById('promo-banner-free');
    const premBanner = document.getElementById('promo-banner-premium');
    if (freeBanner) freeBanner.style.display = isPremium ? 'none' : 'block';
    if (premBanner) premBanner.style.display = isPremium ? 'block' : 'none';
}

function syncUserAvatars(photoSrc) {
    const safeSrc = safeImageUrl(photoSrc);
    const profImg = document.querySelector('.profile-img-lg');
    const emptyAvatar = document.getElementById('empty-state-avatar');
    const matchMyAvatar = document.getElementById('match-my-avatar');
    if (profImg) profImg.src = safeSrc;
    if (emptyAvatar) emptyAvatar.src = safeSrc;
    if (matchMyAvatar) matchMyAvatar.src = safeSrc;
}

// ============================================================================
// Notifications Polling
// ============================================================================

function startNotificationPolling() {
    checkNotifications();
    if (notificationPollInterval) clearInterval(notificationPollInterval);
    notificationPollInterval = setInterval(checkNotifications, 10000);
}

async function checkNotifications() {
    try {
        const res = await fetch('api/notifications.php');
        if (!res.ok) return;
        const data = await res.json();

        if (data.status === 'success') {
            currentLiveLikes = data.total_likes;
            currentLiveChats = data.total_chats;

            const seenLikes = parseInt(localStorage.getItem('seen_likes'), 10) || 0;
            const seenChats = parseInt(localStorage.getItem('seen_chats'), 10) || 0;

            if (currentLiveLikes > seenLikes) {
                document.getElementById('dot-likes').style.display = 'block';
            }
            if (currentLiveChats > seenChats) {
                document.getElementById('dot-chat').style.display = 'block';
            }
        }
    } catch (e) {
        console.error('Notification check failed:', e);
    }
}

function clearBadge(type) {
    if (type === 'likes') {
        localStorage.setItem('seen_likes', String(currentLiveLikes));
        const dot = document.getElementById('dot-likes');
        if (dot) dot.style.display = 'none';
    } else if (type === 'chat') {
        localStorage.setItem('seen_chats', String(currentLiveChats));
        const dot = document.getElementById('dot-chat');
        if (dot) dot.style.display = 'none';
    }
}

// ============================================================================
// Auth, Onboarding & Registration
// ============================================================================

async function requestDemoOtp(phone, purpose) {
    const alertId = purpose === 'login' ? 'login-demo-otp-alert' : 'signup-demo-otp-alert';
    const alertEl = document.getElementById(alertId);
    const boxSelector = purpose === 'login' ? '#step-login-otp .otp-box' : '#step-1-5 .otp-box';
    document.querySelectorAll(boxSelector).forEach((box) => {
        box.value = '';
    });

    if (alertEl) {
        alertEl.innerHTML = '<strong>Demo mode:</strong> Requesting verification code...';
    }

    try {
        const res = await fetch('api/request_otp.php', {
            method: 'POST',
            headers: getCsrfHeaders({ 'Content-Type': 'application/json' }),
            body: JSON.stringify({ phone, purpose }),
        });
        const result = await res.json();
        if (result.status === 'success' && result.demo_otp) {
            if (alertEl) {
                alertEl.innerHTML = `<strong>Demo mode (local):</strong> Enter server-issued code <code>${escapeHtml(result.demo_otp)}</code>`;
            }
            return true;
        }
        alert('❌ ' + (result.message || 'Unable to request verification code.'));
        return false;
    } catch (e) {
        console.error('OTP request error:', e);
        alert('❌ Connection error while requesting verification code.');
        return false;
    }
}

async function nextStep(step) {
    if (step === 'login-otp') {
        const phone = document.getElementById('login-phone').value.trim();
        if (phone.length < 9) {
            document.getElementById('login-phone-error').style.display = 'block';
            return;
        }
        const ok = await requestDemoOtp(phone, 'login');
        if (!ok) return;
    }

    if (step === 1.5) {
        const phone = document.getElementById('signup-phone').value.trim();
        if (phone.length < 9) {
            document.getElementById('signup-phone-error').style.display = 'block';
            return;
        }
        const ok = await requestDemoOtp(phone, 'signup');
        if (!ok) return;
    }

    if (step === 3) {
        const fName = document.getElementById('first-name-input').value.trim();
        const lName = document.getElementById('last-name-input').value.trim();
        const dName = document.getElementById('display-name-input').value.trim();
        const day = document.getElementById('dob-day').value;
        const month = document.getElementById('dob-month').value;
        const year = document.getElementById('dob-year').value;

        let isValid = true;
        if (!fName || !lName || !dName) {
            document.getElementById('name-error').style.display = 'block';
            isValid = false;
        } else {
            document.getElementById('name-error').style.display = 'none';
        }

        if (!day || !month || !year) {
            document.getElementById('dob-error').style.display = 'block';
            isValid = false;
        } else {
            document.getElementById('dob-error').style.display = 'none';
        }

        if (!isValid) return;
    }

    if (step === 4) {
        const selectedGender = document.querySelector('#gender-list .select-item.active');
        if (!selectedGender) {
            document.getElementById('gender-error').style.display = 'block';
            return;
        }
        document.getElementById('gender-error').style.display = 'none';
    }

    if (step === 5) {
        if (uploadedPhotoCount < 2) {
            document.getElementById('photo-error').style.display = 'block';
            return;
        }
        document.getElementById('photo-error').style.display = 'none';
    }

    if (step === 6) {
        const aboutMe = document.getElementById('about-me-input').value.trim();
        let isValid = true;
        if (aboutMe.length === 0) {
            document.getElementById('about-error').style.display = 'block';
            isValid = false;
        }
        if (selectedInterestsCount < 3) {
            document.getElementById('interests-error').style.display = 'block';
            isValid = false;
        }
        if (!isValid) return;
    }

    executeTransition(step);
}

function executeTransition(step) {
    let idToShow = 'step-' + step;
    if (step === 1.5) idToShow = 'step-1-5';
    else if (step === 1.7) idToShow = 'step-1-7';
    else if (step === 'login') idToShow = 'step-login';
    else if (step === 'login-otp') idToShow = 'step-login-otp';

    const bottomNav = document.getElementById('app-bottom-nav');
    if (bottomNav) bottomNav.classList.remove('active');

    document.querySelectorAll('.screen').forEach((screen) => {
        if (screen.classList.contains('active')) {
            screen.classList.remove('active');
            screen.classList.add('exit');
            setTimeout(() => screen.classList.remove('exit'), 400);
        }
    });

    const target = document.getElementById(idToShow);
    if (target) {
        target.classList.remove('exit');
        setTimeout(() => target.classList.add('active'), 50);
    }
}

function moveToNext(current, nextFieldID) {
    if (current.value.length >= 1 && nextFieldID) {
        const nextEl = document.getElementById(nextFieldID);
        if (nextEl) nextEl.focus();
    }
}

function checkOTP(type) {
    const inputs = type === 'login'
        ? document.querySelectorAll('#step-login-otp .otp-box')
        : document.querySelectorAll('#step-1-5 .otp-box');

    let filled = true;
    let otpCode = '';
    inputs.forEach((input) => {
        if (!input.value) filled = false;
        otpCode += input.value.trim();
    });

    if (!filled || otpCode.length !== 6) return;

    if (type === 'login') {
        const phoneVal = document.getElementById('login-phone').value.trim();
        fetch('api/login.php', {
            method: 'POST',
            headers: getCsrfHeaders({ 'Content-Type': 'application/json' }),
            body: JSON.stringify({ phone: phoneVal, otp: otpCode }),
        })
            .then((res) => res.json())
            .then((result) => {
                if (result.status === 'success') {
                    alert('Welcome back, ' + result.user.display_name + '!');
                    isPremium = Number(result.user.is_premium) === 1;
                    syncPremiumBanners();

                    const age = result.user.dob
                        ? (new Date().getFullYear() - new Date(result.user.dob).getFullYear())
                        : 0;
                    document.getElementById('prof-name-text').innerText = `${result.user.display_name}, ${age}`;
                    document.getElementById('prof-about-text').innerText = result.user.bio || 'No bio yet';
                    if (result.user.photo) {
                        syncUserAvatars(result.user.photo);
                    }

                    enterMainApp();
                } else {
                    alert('❌ ' + result.message);
                }
            })
            .catch(() => alert('❌ Connection error'));
    } else {
        pendingSignupOtp = otpCode;
        nextStep(1.7);
    }
}

async function completeSignup() {
    const selectedIntent = document.querySelector('#intent-list .intent-card.active');
    if (!selectedIntent) {
        document.getElementById('intent-error').style.display = 'block';
        return;
    }

    const fName = document.getElementById('first-name-input').value.trim();
    const lName = document.getElementById('last-name-input').value.trim();
    const dName = document.getElementById('display-name-input').value.trim();
    const aboutStr = document.getElementById('about-me-input').value.trim();
    const dobYear = document.getElementById('dob-year').value;
    const dobMonth = document.getElementById('dob-month').value.padStart(2, '0');
    const dobDay = document.getElementById('dob-day').value.padStart(2, '0');

    const photosArray = [];
    for (let i = 1; i <= 6; i++) {
        const imgEl = document.getElementById(`img-preview-${i}`);
        if (imgEl && imgEl.src && imgEl.src.startsWith('data:image')) {
            photosArray.push(imgEl.src);
        }
    }

    const genderEl = document.querySelector('#gender-list .select-item.active');
    const jobTitleVal = (document.getElementById('signup-job-input')?.value || '').trim();
    const educationVal = (document.getElementById('signup-edu-input')?.value || '').trim();
    const showMeEl = document.querySelector('#step-6 .selection-list .select-item.active');
    const sliders = document.querySelectorAll('#step-6 input[type=range]');

    const registerData = {
        phone: document.getElementById('signup-phone').value.trim(),
        otp: pendingSignupOtp,
        first_name: fName,
        last_name: lName,
        display_name: dName,
        dob: `${dobYear}-${dobMonth}-${dobDay}`,
        gender: genderEl ? genderEl.innerText.trim() : '',
        bio: aboutStr,
        job_title: jobTitleVal,
        education: educationVal,
        pref_show_me: showMeEl ? showMeEl.innerText.trim() : 'Everyone',
        pref_age_max: sliders[0] ? sliders[0].value : 35,
        pref_distance: sliders[1] ? sliders[1].value : 50,
        looking_for: selectedIntent.querySelector('h4').innerText.trim(),
        interests: Array.from(document.querySelectorAll('#interests-list-signup .interest-pill.active')).map((p) => p.innerText.trim()),
        photos: photosArray,
    };

    try {
        const response = await fetch('api/register.php', {
            method: 'POST',
            headers: getCsrfHeaders({ 'Content-Type': 'application/json' }),
            body: JSON.stringify(registerData),
        });
        const result = await response.json();

        if (result.status === 'success') {
            alert('🎉 ' + result.message);

            const showName = dName || fName;
            const age = dobYear ? (new Date().getFullYear() - parseInt(dobYear, 10)) : 24;
            document.getElementById('prof-name-text').innerText = `${showName}, ${age}`;
            document.getElementById('prof-about-text').innerText = aboutStr;
            if (photosArray.length > 0) {
                syncUserAvatars(photosArray[0]);
            }

            isPremium = false;
            syncPremiumBanners();
            enterMainApp();
        } else {
            alert('❌ ' + result.message);
        }
    } catch (error) {
        console.error('Signup error:', error);
        alert('❌ System error: Please try using smaller images');
    }
}

async function logout() {
    if (!confirm('Are you sure you want to log out?')) return;

    try {
        await fetch('api/logout.php', {
            method: 'POST',
            headers: getCsrfHeaders(),
        });
    } catch (e) {
        console.error('Logout error:', e);
    }

    if (notificationPollInterval) clearInterval(notificationPollInterval);
    if (chatRefreshInterval) clearInterval(chatRefreshInterval);
    if (matchTimerInterval) clearInterval(matchTimerInterval);

    isPremium = false;
    discoverData = [];
    likesData = [];
    myProfilePhotos = [];
    currentMatchId = 0;
    currentPartnerId = 0;

    document.getElementById('app-bottom-nav').classList.remove('active');
    nextScreen('step-0');
}

function selectOption(element) {
    const parent = element.parentElement;
    parent.querySelectorAll('.select-item, .intent-card').forEach((el) => el.classList.remove('active'));
    element.classList.add('active');

    if (parent.id === 'gender-list') document.getElementById('gender-error').style.display = 'none';
    if (parent.id === 'intent-list') document.getElementById('intent-error').style.display = 'none';
}

function toggleSignupInterest(element) {
    if (element.classList.contains('active')) {
        element.classList.remove('active');
        selectedInterestsCount--;
    } else {
        if (selectedInterestsCount >= 5) {
            const errTxt = document.getElementById('interests-error');
            errTxt.innerText = 'You can only select up to 5 interests.';
            errTxt.style.color = 'var(--text-gray)';
            errTxt.style.display = 'block';
            setTimeout(() => {
                if (selectedInterestsCount >= 3) errTxt.style.display = 'none';
                errTxt.innerText = '⚠️ Please select between 3 and 5 interests.';
                errTxt.style.color = '#E11D48';
            }, 2000);
            return;
        }
        element.classList.add('active');
        selectedInterestsCount++;
    }
    if (selectedInterestsCount >= 3) {
        document.getElementById('interests-error').style.display = 'none';
    }
}

function previewProfilePhoto(input, imgId) {
    const file = input.files[0];
    if (file && file.type.startsWith('image/')) {
        const reader = new FileReader();
        reader.onload = function (e) {
            const parentBox = input.parentElement;
            const imgElement = document.getElementById(imgId);
            imgElement.src = e.target.result;
            parentBox.classList.add('has-image');

            if (!parentBox.hasAttribute('data-uploaded')) {
                parentBox.setAttribute('data-uploaded', 'true');
                uploadedPhotoCount++;
                document.getElementById('photo-count-text').innerText = `${uploadedPhotoCount}/6 photos uploaded`;

                if (uploadedPhotoCount >= 2) {
                    document.getElementById('photo-error').style.display = 'none';
                    document.getElementById('photo-count-text').style.color = 'var(--primary-purple)';
                    document.getElementById('photo-count-text').style.fontWeight = '600';
                }
            }
        };
        reader.readAsDataURL(file);
    }
}

function initDateSelects() {
    const daySelect = document.getElementById('dob-day');
    const monthSelect = document.getElementById('dob-month');
    const yearSelect = document.getElementById('dob-year');
    if (!daySelect || !monthSelect || !yearSelect) return;

    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    const startYear = new Date().getFullYear() - 18;

    monthSelect.innerHTML = '<option value="">Month</option>';
    months.forEach((month, index) => {
        const opt = document.createElement('option');
        opt.value = String(index + 1);
        opt.textContent = month;
        monthSelect.appendChild(opt);
    });

    yearSelect.innerHTML = '<option value="">Year</option>';
    for (let y = startYear; y >= 1920; y--) {
        const opt = document.createElement('option');
        opt.value = String(y);
        opt.textContent = String(y);
        yearSelect.appendChild(opt);
    }

    function updateDays() {
        const selectedMonth = parseInt(monthSelect.value, 10);
        const selectedYear = parseInt(yearSelect.value, 10);
        const currentDay = parseInt(daySelect.value, 10);

        let daysInMonth = 31;
        if (selectedMonth) {
            if (selectedYear) {
                daysInMonth = new Date(selectedYear, selectedMonth, 0).getDate();
            } else if (selectedMonth === 2) {
                daysInMonth = 29;
            } else if ([4, 6, 9, 11].includes(selectedMonth)) {
                daysInMonth = 30;
            }
        }

        daySelect.innerHTML = '<option value="">Day</option>';
        for (let d = 1; d <= daysInMonth; d++) {
            const opt = document.createElement('option');
            opt.value = String(d);
            opt.textContent = d < 10 ? '0' + d : String(d);
            if (d === currentDay) opt.selected = true;
            daySelect.appendChild(opt);
        }
    }

    updateDays();
    monthSelect.addEventListener('change', updateDays);
    yearSelect.addEventListener('change', updateDays);

    const firstNameInput = document.getElementById('first-name-input');
    if (firstNameInput) {
        firstNameInput.addEventListener('input', () => {
            document.getElementById('name-error').style.display = 'none';
        });
    }
}

// ============================================================================
// Navigation & Screen Transitions
// ============================================================================

function nextScreen(idToShow) {
    document.querySelectorAll('.screen').forEach((screen) => {
        if (screen.classList.contains('active')) {
            screen.classList.remove('active');
            screen.classList.add('exit');
            setTimeout(() => screen.classList.remove('exit'), 300);
        }
    });

    const target = document.getElementById(idToShow);
    if (target) {
        target.classList.remove('exit');
        setTimeout(() => target.classList.add('active'), 50);
    }

    const bottomNav = document.getElementById('app-bottom-nav');
    if (target && target.classList.contains('has-bottom-nav')) {
        bottomNav.classList.add('active');
    } else {
        bottomNav.classList.remove('active');
    }
}

function switchTab(tabName) {
    const menuItems = ['discover', 'likes', 'messages', 'profile'];
    menuItems.forEach((item) => {
        const navEl = document.getElementById('nav-' + item);
        if (navEl) {
            navEl.classList.remove('active');
            const svg = navEl.querySelector('svg');
            if (svg) svg.setAttribute('fill', 'none');
        }
    });

    const activeNav = document.getElementById('nav-' + tabName);
    if (activeNav) {
        activeNav.classList.add('active');
        const activeSvg = activeNav.querySelector('svg');
        if (activeSvg) activeSvg.setAttribute('fill', 'currentColor');
    }

    if (tabName === 'likes') {
        clearBadge('likes');
        nextScreen('app-likes');
        fetchLikesFromDB().then(() => checkLikesViewState());
    } else {
        nextScreen('app-' + tabName);
        if (tabName === 'messages') {
            clearBadge('chat');
            fetchChatListFromDB();
        } else if (tabName === 'profile') {
            fetchUserStats();
            loadExistingProfileData();
        } else if (tabName === 'settings') {
            fetchBlockedCount();
            loadExistingProfileData();
        }
    }

    prevAppScreen = 'app-' + tabName;
}

function closeUpsell() {
    document.getElementById('upsell-modal').classList.remove('active');
}

function backFromPremium() {
    nextScreen(prevAppScreen);
    document.getElementById('app-bottom-nav').classList.add('active');
}

// ============================================================================
// Discovery & Swipe Card Stack
// ============================================================================

async function fetchProfilesFromDB() {
    try {
        const stackEl = document.getElementById('card-stack');
        const emptyEl = document.getElementById('empty-state');
        const actionEl = document.getElementById('action-row');

        if (stackEl) stackEl.style.opacity = '0.5';

        const response = await fetch('api/discover.php');
        const result = await response.json();

        if (result.status === 'success') {
            discoverData = result.data || [];

            if (discoverData.length > 0) {
                if (stackEl) {
                    stackEl.style.display = 'block';
                    stackEl.style.opacity = '1';
                }
                if (actionEl) actionEl.style.display = 'flex';
                if (emptyEl) emptyEl.style.display = 'none';

                discIdx = 0;
                renderCard('card-front', discoverData, discIdx);
                renderCard('card-back', discoverData, discIdx + 1);
                initSwipe('discover', 'card-front', 'stamp-like', 'stamp-nope');
            } else {
                if (stackEl) stackEl.style.display = 'none';
                if (actionEl) actionEl.style.display = 'none';
                if (emptyEl) emptyEl.style.display = 'flex';
            }
        } else {
            if (stackEl) stackEl.style.display = 'none';
            if (actionEl) actionEl.style.display = 'none';
            if (emptyEl) emptyEl.style.display = 'flex';
        }
    } catch (error) {
        console.error('Fetch discover profiles error:', error);
    }
}

function renderCard(cardId, dataArray, idx) {
    const cardEl = document.getElementById(cardId);
    if (!cardEl || idx >= dataArray.length) return;

    const p = dataArray[idx];
    if (!p) return;

    cardEl.querySelector('.card-img').src = safeImageUrl(p.img);
    cardEl.querySelector('.card-name').innerText = p.name;
    cardEl.querySelector('.card-dist').innerHTML =
        `📍 ${escapeHtml(p.dist)} <span style="background:var(--gradient-btn); color:white; padding:2px 8px; border-radius:12px; margin-left:8px; font-size:10px; font-weight:800; box-shadow: 0 2px 4px rgba(0,0,0,0.2);">🔥 ${escapeHtml(p.match_score)} PTS</span>`;

    const shortName = String(p.name || '').split(',')[0];
    cardEl.querySelectorAll('.menu-name-placeholder').forEach((el) => {
        el.innerText = shortName;
    });

    let basicsHTML = '';
    if (p.gender) basicsHTML += `<div style="display:flex; align-items:center; gap:10px; font-size:13px; color:var(--text-gray); margin-bottom:6px;"><span style="font-size:15px; width:18px; text-align:center;">👤</span> ${escapeHtml(p.gender)}</div>`;
    if (p.edu) basicsHTML += `<div style="display:flex; align-items:center; gap:10px; font-size:13px; color:var(--text-gray); margin-bottom:6px;"><span style="font-size:15px; width:18px; text-align:center;">🎓</span> ${escapeHtml(p.edu)}</div>`;
    if (p.job) basicsHTML += `<div style="display:flex; align-items:center; gap:10px; font-size:13px; color:var(--text-gray); margin-bottom:6px;"><span style="font-size:15px; width:18px; text-align:center;">💼</span> ${escapeHtml(p.job)}</div>`;
    if (p.looking_for) basicsHTML += `<div style="display:flex; align-items:center; gap:10px; font-size:13px; color:var(--text-gray); margin-bottom:12px;"><span style="font-size:15px; width:18px; text-align:center;">🔍</span> Looking for: <strong style="color:var(--text-dark);">${escapeHtml(p.looking_for)}</strong></div>`;

    const bioEl = cardEl.querySelector('.card-bio');
    if (bioEl) {
        let basicsContainer = cardEl.querySelector('.card-basics');
        if (!basicsContainer) {
            basicsContainer = document.createElement('div');
            basicsContainer.className = 'card-basics';
            bioEl.parentNode.insertBefore(basicsContainer, bioEl);
        }
        basicsContainer.innerHTML = basicsHTML;

        if (p.bio && p.bio.trim() !== '') {
            bioEl.innerHTML = `<i>ⓘ</i> <span>${escapeHtml(p.bio)}</span>`;
            bioEl.style.display = 'flex';
        } else {
            bioEl.style.display = 'none';
        }
    }

    let pillsHTML = '';
    if (Array.isArray(p.interests) && p.interests.length > 0) {
        p.interests.forEach((interest) => {
            pillsHTML += `<div class="pill-mini">${escapeHtml(interest)}</div>`;
        });
    }
    const pillContainer = cardEl.querySelector('.pill-container');
    if (pillContainer) pillContainer.innerHTML = pillsHTML;

    cardEl.style.transform = cardId.includes('back') ? 'scale(0.95)' : '';

    if (cardId === 'card-front' || cardId === 'likes-card-front') {
        if (cardId === 'card-front') currentDiscoverPhotoIdx = 0;
        else currentLikesPhotoIdx = 0;

        const indContainer = cardEl.querySelector('.photo-indicators');
        if (indContainer) {
            indContainer.innerHTML = '';
            let photoList = Array.isArray(p.photos) ? p.photos : [];
            if (photoList.length === 0) photoList = [p.img];

            if (photoList.length > 1) {
                photoList.forEach((_, i) => {
                    const dash = document.createElement('div');
                    dash.className = 'indicator-dash' + (i === 0 ? ' active' : '');
                    indContainer.appendChild(dash);
                });
            }
        }
    }
}

function initSwipe(mode, cardId, stampLikeId, stampNopeId) {
    const card = document.getElementById(cardId);
    if (!card) return;

    const newCard = card.cloneNode(true);
    card.parentNode.replaceChild(newCard, card);
    const activeCard = document.getElementById(cardId);
    const stampLike = document.getElementById(stampLikeId);
    const stampNope = document.getElementById(stampNopeId);

    let startX = 0;
    let startY = 0;
    let currentX = 0;
    let currentY = 0;
    let isDragging = false;

    function startDrag(e) {
        if (e.target.closest('.card-details') || e.target.closest('.card-menu-btn')) return;
        if (e.target.classList.contains('photo-nav-left') || e.target.classList.contains('photo-nav-right')) return;
        isDragging = true;
        startX = e.type.includes('mouse') ? e.clientX : e.touches[0].clientX;
        startY = e.type.includes('mouse') ? e.clientY : e.touches[0].clientY;
        activeCard.style.transition = 'none';
    }

    function drag(e) {
        if (!isDragging) return;
        const x = e.type.includes('mouse') ? e.clientX : e.touches[0].clientX;
        const y = e.type.includes('mouse') ? e.clientY : e.touches[0].clientY;

        currentX = x - startX;
        currentY = y - startY;

        if (Math.abs(currentY) > Math.abs(currentX) + 20) {
            isDragging = false;
            endDrag();
            return;
        }

        const rotate = currentX * 0.05;
        activeCard.style.transform = `translateX(${currentX}px) translateY(${Math.abs(currentX) * 0.1}px) rotate(${rotate}deg)`;

        if (currentX > 0) {
            stampLike.style.opacity = String(Math.min(currentX / 100, 1));
            stampNope.style.opacity = '0';
        } else {
            stampNope.style.opacity = String(Math.min(Math.abs(currentX) / 100, 1));
            stampLike.style.opacity = '0';
        }
    }

    function endDrag() {
        if (!isDragging) return;
        isDragging = false;
        activeCard.style.transition = 'transform 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275), opacity 0.3s ease';

        if (currentX > 100) {
            executeSwipeOut(mode, true);
        } else if (currentX < -100) {
            executeSwipeOut(mode, false);
        } else {
            activeCard.style.transform = 'translateX(0px) translateY(0px) rotate(0deg)';
            stampLike.style.opacity = '0';
            stampNope.style.opacity = '0';
        }
        currentX = 0;
        currentY = 0;
    }

    activeCard.addEventListener('touchstart', startDrag);
    activeCard.addEventListener('touchmove', drag);
    activeCard.addEventListener('touchend', endDrag);
    activeCard.addEventListener('mousedown', startDrag);
    document.addEventListener('mousemove', drag);
    document.addEventListener('mouseup', endDrag);
}

function buttonSwipe(mode, isLike) {
    const dataArr = mode === 'discover' ? discoverData : likesData;
    const idx = mode === 'discover' ? discIdx : likeIdx;
    if (idx >= dataArr.length) return;

    const cardId = mode === 'discover' ? 'card-front' : 'likes-card-front';
    const stampLikeId = mode === 'discover' ? 'stamp-like' : 'likes-stamp-like';
    const stampNopeId = mode === 'discover' ? 'stamp-nope' : 'likes-stamp-nope';

    const card = document.getElementById(cardId);
    card.style.transition = 'transform 0.5s ease-out, opacity 0.4s ease';
    if (isLike) document.getElementById(stampLikeId).style.opacity = '1';
    else document.getElementById(stampNopeId).style.opacity = '1';

    executeSwipeOut(mode, isLike);
}

function executeSwipeOut(mode, isLike) {
    const isDiscover = mode === 'discover';
    const dataArr = isDiscover ? discoverData : likesData;
    let currentIdx = isDiscover ? discIdx : likeIdx;
    const swipedProfile = dataArr[currentIdx];

    if (swipedProfile) {
        fetch('api/swipe.php', {
            method: 'POST',
            headers: getCsrfHeaders({ 'Content-Type': 'application/json' }),
            body: JSON.stringify({
                target_user_id: swipedProfile.id,
                action: isLike ? 'like' : 'nope',
            }),
        })
            .then((res) => res.json())
            .then((result) => {
                if (result.status === 'success' && result.is_match) {
                    triggerMatch(swipedProfile);
                    fetchChatListFromDB();
                    fetchUserStats();
                }
            })
            .catch((err) => console.error('Swipe error:', err));
    }

    const cardFrontId = isDiscover ? 'card-front' : 'likes-card-front';
    const cardBackId = isDiscover ? 'card-back' : 'likes-card-back';
    const btnUndoId = isDiscover ? 'btn-undo' : 'likes-btn-undo';
    const stackId = isDiscover ? 'card-stack' : 'likes-card-stack';
    const stampLikeId = isDiscover ? 'stamp-like' : 'likes-stamp-like';
    const stampNopeId = isDiscover ? 'stamp-nope' : 'likes-stamp-nope';

    const card = document.getElementById(cardFrontId);
    const nextCard = document.getElementById(cardBackId);

    lastSwiped = { mode, idx: currentIdx };
    document.getElementById(btnUndoId).style.color = 'var(--primary-purple)';

    card.style.transform = isLike ? 'translateX(150%) rotate(15deg)' : 'translateX(-150%) rotate(-15deg)';
    card.style.opacity = '0';

    nextCard.style.transition = 'transform 0.3s ease, opacity 0.3s ease';
    nextCard.style.transform = 'scale(1)';
    nextCard.style.opacity = '1';

    setTimeout(() => {
        currentIdx++;
        if (isDiscover) discIdx = currentIdx;
        else likeIdx = currentIdx;

        if (currentIdx >= dataArr.length) {
            document.getElementById(stackId).style.display = 'none';
            if (isDiscover) {
                document.getElementById('action-row').style.display = 'none';
                document.getElementById('empty-state').style.display = 'flex';
            } else {
                document.getElementById('likes-action-row').style.display = 'none';
                document.getElementById('likes-subtitle').innerText = "You've caught up!";
            }
        } else {
            renderCard(cardFrontId, dataArr, currentIdx);
            card.style.transition = 'none';
            card.style.transform = 'translateX(0) translateY(0) rotate(0)';
            card.style.opacity = '1';
            document.getElementById(stampLikeId).style.opacity = '0';
            document.getElementById(stampNopeId).style.opacity = '0';

            if (currentIdx + 1 < dataArr.length) {
                renderCard(cardBackId, dataArr, currentIdx + 1);
                nextCard.style.transition = 'none';
                nextCard.style.transform = 'scale(0.95)';
                nextCard.style.opacity = '0.8';
            } else {
                nextCard.style.opacity = '0';
            }

            if (!isDiscover) updateLikesProgress();
        }
    }, 400);
}

function handleUndo(mode) {
    if (!isPremium) {
        document.getElementById('upsell-modal').classList.add('active');
        return;
    }
    if (lastSwiped.mode !== mode) {
        alert('Nothing to undo here!');
        return;
    }

    const isDiscover = mode === 'discover';
    const dataArr = isDiscover ? discoverData : likesData;
    const currentIdx = lastSwiped.idx;

    if (isDiscover) discIdx = currentIdx;
    else likeIdx = currentIdx;

    const cardFrontId = isDiscover ? 'card-front' : 'likes-card-front';
    const cardBackId = isDiscover ? 'card-back' : 'likes-card-back';
    const stackId = isDiscover ? 'card-stack' : 'likes-card-stack';
    const btnUndoId = isDiscover ? 'btn-undo' : 'likes-btn-undo';

    document.getElementById(stackId).style.display = 'block';
    if (isDiscover) {
        document.getElementById('empty-state').style.display = 'none';
        document.getElementById('action-row').style.display = 'flex';
    } else {
        document.getElementById('likes-action-row').style.display = 'flex';
        updateLikesProgress();
    }

    const cardFront = document.getElementById(cardFrontId);
    const cardBack = document.getElementById(cardBackId);

    renderCard(cardFrontId, dataArr, currentIdx);
    cardFront.style.transition = 'none';
    cardFront.style.transform = 'translateX(-100%) rotate(-15deg)';
    cardFront.style.opacity = '0';

    if (currentIdx + 1 < dataArr.length) {
        renderCard(cardBackId, dataArr, currentIdx + 1);
        cardBack.style.transition = 'transform 0.3s ease';
        cardBack.style.transform = 'scale(0.95)';
        cardBack.style.opacity = '0.8';
    } else {
        cardBack.style.opacity = '0';
    }

    setTimeout(() => {
        cardFront.style.transition = 'transform 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275), opacity 0.3s ease';
        cardFront.style.transform = 'translateX(0) translateY(0) rotate(0)';
        cardFront.style.opacity = '1';
    }, 50);

    lastSwiped = { mode: null, idx: 0 };
    document.getElementById(btnUndoId).style.color = 'var(--text-light)';
}

function changeDiscoverPhoto(dir, event) {
    if (event) event.stopPropagation();
    const p = discoverData[discIdx];
    if (!p) return;

    const photoList = (Array.isArray(p.photos) && p.photos.length > 0) ? p.photos : [p.img];
    if (photoList.length <= 1) return;

    if (dir === 'next' && currentDiscoverPhotoIdx < photoList.length - 1) currentDiscoverPhotoIdx++;
    if (dir === 'prev' && currentDiscoverPhotoIdx > 0) currentDiscoverPhotoIdx--;

    const cardEl = document.getElementById('card-front');
    cardEl.querySelector('.card-img').src = safeImageUrl(photoList[currentDiscoverPhotoIdx]);
    cardEl.querySelectorAll('.indicator-dash').forEach((d, i) => {
        d.className = 'indicator-dash' + (i === currentDiscoverPhotoIdx ? ' active' : '');
    });
}

function changeLikesPhoto(dir, event) {
    if (event) event.stopPropagation();
    const p = likesData[likeIdx];
    if (!p) return;

    const photoList = (Array.isArray(p.photos) && p.photos.length > 0) ? p.photos : [p.img];
    if (photoList.length <= 1) return;

    if (dir === 'next' && currentLikesPhotoIdx < photoList.length - 1) currentLikesPhotoIdx++;
    if (dir === 'prev' && currentLikesPhotoIdx > 0) currentLikesPhotoIdx--;

    const cardEl = document.getElementById('likes-card-front');
    cardEl.querySelector('.card-img').src = safeImageUrl(photoList[currentLikesPhotoIdx]);
    cardEl.querySelectorAll('.indicator-dash').forEach((d, i) => {
        d.className = 'indicator-dash' + (i === currentLikesPhotoIdx ? ' active' : '');
    });
}

// ============================================================================
// Likes, Premium & Quick Match
// ============================================================================

async function fetchLikesFromDB() {
    try {
        const response = await fetch('api/likes.php');
        const result = await response.json();

        if (result.status === 'success') {
            likesData = result.data || [];
            likeIdx = 0;
            const likesCount = likesData.length;

            const badgeEl = document.querySelector('.likes-badge');
            if (badgeEl) badgeEl.innerText = `🤍 ${likesCount}`;

            const titleEl = document.getElementById('likes-title');
            if (titleEl) titleEl.innerText = `🤍 ${likesCount} Likes`;

            const modalText = document.querySelector('#upsell-modal p');
            if (modalText) {
                modalText.innerText = `Upgrade to Premium to see all ${likesCount} people who liked your profile and match instantly!`;
            }

            renderLikesGrid();
        }
    } catch (error) {
        console.error('Fetch likes error:', error);
    }
}

function renderLikesGrid() {
    const grid = document.getElementById('likes-grid');
    if (!grid) return;
    grid.innerHTML = '';

    likesData.forEach((p) => {
        const card = document.createElement('div');
        card.style.cssText = 'aspect-ratio: 3/4; border-radius: 16px; overflow: hidden; position: relative; cursor: pointer; background: var(--border-color);';
        card.onclick = () => document.getElementById('upsell-modal').classList.add('active');
        card.innerHTML = `
            <img src="${escapeHtml(safeImageUrl(p.img))}" alt="Blurred admirer" style="width:100%; height:100%; object-fit:cover;">
            <div style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; backdrop-filter: blur(15px); background: rgba(255,255,255,0.2); display: flex; justify-content: center; align-items: center;">
                <span style="background: rgba(0,0,0,0.5); color: white; padding: 6px 12px; border-radius: 20px; font-size: 12px; font-weight: 600;">See Profile</span>
            </div>
        `;
        grid.appendChild(card);
    });
}

function renderLikesProgress() {
    const bar = document.getElementById('likes-progress-bar');
    if (!bar) return;
    bar.innerHTML = '';
    for (let i = 0; i < likesData.length; i++) {
        const dash = document.createElement('div');
        dash.className = 'likes-dash';
        dash.id = `dash-${i}`;
        bar.appendChild(dash);
    }
}

function updateLikesProgress() {
    const idxEl = document.getElementById('likes-index');
    const totalEl = document.getElementById('likes-total');
    if (idxEl) idxEl.innerText = String(likeIdx + 1 > likesData.length ? likesData.length : likeIdx + 1);
    if (totalEl) totalEl.innerText = String(likesData.length);

    for (let i = 0; i < likesData.length; i++) {
        const dash = document.getElementById(`dash-${i}`);
        if (dash) {
            dash.style.background = i <= likeIdx ? 'white' : 'rgba(255,255,255,0.3)';
        }
    }
}

function checkLikesViewState() {
    const lockedView = document.getElementById('likes-locked-view');
    const unlockedView = document.getElementById('likes-unlocked-view');
    const emptyView = document.getElementById('likes-empty-view');
    const freeContent = document.getElementById('empty-free-content');
    const premiumContent = document.getElementById('empty-premium-content');
    const emptyIcon = document.getElementById('likes-empty-icon');
    const titleEl = document.getElementById('likes-title');

    if (!likesData || likesData.length === 0) {
        if (lockedView) lockedView.style.display = 'none';
        if (unlockedView) unlockedView.style.display = 'none';
        if (emptyView) {
            emptyView.style.display = 'flex';
            if (isPremium) {
                freeContent.style.display = 'none';
                premiumContent.style.display = 'block';
                emptyIcon.innerText = '🚀';
            } else {
                freeContent.style.display = 'block';
                premiumContent.style.display = 'none';
                emptyIcon.innerText = '🔍';
            }
        }
        if (titleEl) titleEl.innerText = '🤍 0 Likes';
        return;
    }

    if (emptyView) emptyView.style.display = 'none';

    if (isPremium) {
        lockedView.style.display = 'none';
        unlockedView.style.display = 'flex';
        titleEl.innerText = `🤍 ${likesData.length} Likes`;

        document.getElementById('likes-card-stack').style.display = 'block';
        document.getElementById('likes-action-row').style.display = 'flex';

        renderLikesProgress();
        renderCard('likes-card-front', likesData, likeIdx);
        renderCard('likes-card-back', likesData, likeIdx + 1);
        initSwipe('likes', 'likes-card-front', 'likes-stamp-like', 'likes-stamp-nope');
        updateLikesProgress();
    } else {
        lockedView.style.display = 'flex';
        unlockedView.style.display = 'none';
        titleEl.innerText = `🤍 ${likesData.length} Likes`;
    }
}

function activateBoost() {
    alert('🚀 Spotlight Activated! Your profile is now prioritized in your area for 30 minutes.');
}

async function upgradePremium() {
    try {
        const res = await fetch('api/upgrade_premium.php', {
            method: 'POST',
            headers: getCsrfHeaders(),
        });
        const result = await res.json();

        if (result.status === 'success') {
            isPremium = true;
            syncPremiumBanners();
            alert('👑 ' + result.message);

            backFromPremium();
            switchTab('likes');
        } else {
            alert('❌ Upgrade failed: ' + result.message);
        }
    } catch (e) {
        console.error('Upgrade error:', e);
        alert('❌ Connection error');
    }
}

function handleLikesClick() {
    if (isPremium) {
        openLikedMeList();
    } else {
        document.getElementById('upsell-modal').classList.add('active');
    }
}

async function openLikedMeList() {
    document.getElementById('liked-me-subpage').classList.add('active');
    const container = document.getElementById('liked-me-list-container');
    container.innerHTML = '<p style="text-align:center; padding:40px; color:#999;">Loading admirers...</p>';

    try {
        const res = await fetch('api/likes.php');
        const result = await res.json();

        if (result.status === 'success') {
            const items = result.data || [];
            if (items.length === 0) {
                container.innerHTML = '<div style="text-align:center; padding:60px 20px;"><div style="font-size:40px; margin-bottom:10px;">👻</div><p style="color:#999; font-size:14px;">No new likes yet. Keep swiping!</p></div>';
                return;
            }

            likedUserRegistry.clear();
            container.innerHTML = items.map((user) => {
                const shortName = String(user.name || '').split(',')[0];
                const safeImg = safeImageUrl(user.img);
                likedUserRegistry.set(Number(user.id), { id: Number(user.id), name: shortName, img: safeImg });

                let cleanTime = timeSince(user.liked_at).replace('Active ', '');
                if (cleanTime === 'now') cleanTime = 'Just now';
                const timeDisplay = `Liked ${cleanTime}`;

                const buttonHtml = user.is_matched
                    ? `<button onclick="document.getElementById('liked-me-subpage').classList.remove('active'); switchTab('messages');" style="background:#F2F2F2; color:var(--text-dark); border:none; padding:8px 18px; border-radius:20px; font-size:12px; font-weight:700; cursor:pointer;">💬 Chat</button>`
                    : `<button onclick="quickMatchById(${Number(user.id)})" class="auri-btn-pink-small" style="background:var(--gradient-btn);">Match</button>`;

                return `
                    <div class="blocked-user-card" style="margin-bottom: 12px; border: 1px solid #FAFAFA;">
                        <div style="display:flex; align-items:center;">
                            <div class="blocked-user-avatar-wrap" style="width:48px; height:48px;">
                                <img src="${escapeHtml(safeImg)}" alt="${escapeHtml(shortName)}" style="width:100%; height:100%; object-fit:cover;">
                            </div>
                            <div class="blocked-user-info">
                                <span class="blocked-user-name">${escapeHtml(user.name)}</span>
                                <span class="blocked-user-status" style="color:var(--primary-pink); font-weight:500; font-size:12px;">${escapeHtml(timeDisplay)}</span>
                            </div>
                        </div>
                        ${buttonHtml}
                    </div>
                `;
            }).join('');
        }
    } catch (e) {
        console.error('Fetch liked list failed:', e);
    }
}

async function quickMatchById(targetId) {
    const target = likedUserRegistry.get(Number(targetId));
    if (!target) return;

    try {
        const res = await fetch('api/swipe.php', {
            method: 'POST',
            headers: getCsrfHeaders({ 'Content-Type': 'application/json' }),
            body: JSON.stringify({ target_user_id: target.id, action: 'like' }),
        });
        const result = await res.json();

        if (result.status === 'success' && result.is_match) {
            document.getElementById('match-name-popup').innerText = target.name;
            document.getElementById('match-img-popup').src = safeImageUrl(target.img);
            document.getElementById('match-modal').classList.add('active');
            startTimer();

            openLikedMeList();
            fetchChatListFromDB();
            fetchUserStats();
        }
    } catch (e) {
        console.error('Quick match failed:', e);
    }
}

function triggerMatch(profile) {
    document.getElementById('match-name-popup').innerText = String(profile.name || '').split(',')[0];
    document.getElementById('match-img-popup').src = safeImageUrl(profile.img);
    document.getElementById('match-modal').classList.add('active');
    startTimer();
}

function closeMatchModal() {
    document.getElementById('match-modal').classList.remove('active');
    clearInterval(matchTimerInterval);
}

function startTimer() {
    let sec = 12;
    clearInterval(matchTimerInterval);
    document.getElementById('sec-timer').innerText = String(sec);
    matchTimerInterval = setInterval(() => {
        sec--;
        if (sec < 0) sec = 59;
        document.getElementById('sec-timer').innerText = sec < 10 ? '0' + sec : String(sec);
    }, 1000);
}

// ============================================================================
// Chat List & Conversation Room
// ============================================================================

async function fetchChatListFromDB() {
    try {
        const res = await fetch('api/chat_list.php');
        const result = await res.json();

        if (result.status === 'success') {
            renderChatList(result.data.newMatches || [], result.data.activeChats || []);
        }
    } catch (e) {
        console.error('Error fetching chat list:', e);
    }
}

function renderChatList(newMatches, activeChats) {
    chatRoomRegistry.clear();

    const newMatchesContainer = document.getElementById('new-matches-list');
    const newCountBadge = document.getElementById('new-matches-count');

    if (newMatches.length > 0) {
        newCountBadge.innerText = String(newMatches.length);
        newCountBadge.style.display = 'inline-block';

        newMatchesContainer.innerHTML = newMatches.map((m) => {
            const shortName = String(m.name || '').split(',')[0];
            const safeImg = safeImageUrl(m.img);
            chatRoomRegistry.set(Number(m.match_id), {
                matchId: Number(m.match_id),
                partnerId: Number(m.partner_id),
                name: shortName,
                img: safeImg,
            });

            return `
                <div onclick="openChatRoomById(${Number(m.match_id)})" class="match-bubble">
                    <div class="match-avatar"><img src="${escapeHtml(safeImg)}" alt="${escapeHtml(shortName)}"></div>
                    <div class="match-name">${escapeHtml(shortName)}</div>
                    <div class="unread-dot" style="display: block; width: 12px; height: 12px; top: 0px; right: 4px;"></div>
                </div>
            `;
        }).join('');
    } else {
        newCountBadge.style.display = 'none';
        newMatchesContainer.innerHTML = '<div style="font-size: 12px; color: var(--text-gray); padding: 10px; text-align: center; width: 100%;">No new matches right now. Keep swiping!</div>';
    }

    const activeChatsContainer = document.getElementById('chat-list-container');

    if (activeChats.length > 0) {
        activeChatsContainer.innerHTML = activeChats.map((c) => {
            const shortName = String(c.name || '').split(',')[0];
            const safeImg = safeImageUrl(c.img);
            chatRoomRegistry.set(Number(c.match_id), {
                matchId: Number(c.match_id),
                partnerId: Number(c.partner_id),
                name: shortName,
                img: safeImg,
            });

            const unreadClass = c.is_unread ? 'unread' : '';
            const dotHtml = c.is_unread
                ? '<div style="width:10px; height:10px; background:var(--primary-pink); border-radius:50%; flex-shrink:0;"></div>'
                : '';

            return `
                <div class="list-item" onclick="openChatRoomById(${Number(c.match_id)})">
                    <img src="${escapeHtml(safeImg)}" alt="${escapeHtml(shortName)}" class="list-avatar">
                    <div class="list-info">
                        <div class="list-name-row">
                            <div class="list-name" style="${c.is_unread ? 'font-weight: 800;' : ''}">${escapeHtml(shortName)}</div>
                            <div class="list-time" style="${c.is_unread ? 'color: var(--primary-pink); font-weight: 700;' : ''}">${escapeHtml(c.time)}</div>
                        </div>
                        <div style="display: flex; align-items: center; justify-content: space-between;">
                            <div class="list-msg ${unreadClass}">${escapeHtml(c.last_message)}</div>
                            ${dotHtml}
                        </div>
                    </div>
                </div>
            `;
        }).join('');
    } else {
        activeChatsContainer.innerHTML = `
            <div style="text-align: center; color: var(--text-light); margin-top: 40px; font-size: 14px;">
                No messages yet.<br>Start a conversation with your matches!
            </div>
        `;
    }
}

function filterChatList() {
    const keyword = (document.getElementById('chat-search-input')?.value || '').toLowerCase();
    document.querySelectorAll('#chat-list-container .list-item').forEach((item) => {
        const name = (item.querySelector('.list-name')?.innerText || '').toLowerCase();
        item.style.display = name.includes(keyword) ? 'flex' : 'none';
    });
}

function openChatRoomById(matchId) {
    const entry = chatRoomRegistry.get(Number(matchId));
    if (!entry) return;
    openChatRoom(entry.matchId, entry.partnerId, entry.name, entry.img);
}

function openChatRoom(matchId, partnerId, partnerName, partnerImg) {
    currentMatchId = Number(matchId);
    currentPartnerId = Number(partnerId);
    currentChatTargetId = Number(partnerId);
    currentChatUser = partnerName;

    document.getElementById('chat-header-name').innerText = partnerName;
    document.getElementById('chat-header-img').src = safeImageUrl(partnerImg);

    const shortName = String(partnerName || '').split(',')[0];
    const reportNameEl = document.getElementById('chat-menu-report-name');
    const blockNameEl = document.getElementById('chat-menu-block-name');
    if (reportNameEl) reportNameEl.innerText = shortName;
    if (blockNameEl) blockNameEl.innerText = shortName;

    markMessagesAsRead(currentMatchId);
    document.getElementById('chat-body').innerHTML = '';
    loadMessages();
    nextScreen('app-chat');

    clearInterval(chatRefreshInterval);
    chatRefreshInterval = setInterval(loadMessages, 3000);
}

async function markMessagesAsRead(matchId) {
    try {
        await fetch('api/mark_read.php', {
            method: 'POST',
            headers: getCsrfHeaders({ 'Content-Type': 'application/json' }),
            body: JSON.stringify({ match_id: matchId }),
        });
    } catch (e) {
        console.error('Mark read error:', e);
    }
}

function updateBlockUI(isBlocked) {
    const inputArea = document.getElementById('chat-input-area');
    const noticeBar = document.getElementById('chat-block-notice');
    if (inputArea) inputArea.style.display = isBlocked ? 'none' : 'flex';
    if (noticeBar) noticeBar.style.display = isBlocked ? 'block' : 'none';
}

function timeSince(dateStr) {
    if (!dateStr) return 'Offline';
    const date = new Date(String(dateStr).replace(/-/g, '/'));
    const seconds = Math.floor((new Date() - date) / 1000);

    if (seconds < 120) return 'Active now';
    const minutes = Math.floor(seconds / 60);
    if (minutes < 60) return `Active ${minutes}m ago`;
    const hours = Math.floor(minutes / 60);
    if (hours < 24) return `Active ${hours}h ago`;
    const days = Math.floor(hours / 24);
    return `Active ${days}d ago`;
}

async function loadMessages() {
    if (!currentMatchId) return;

    try {
        const res = await fetch(`api/messages.php?match_id=${encodeURIComponent(currentMatchId)}&t=${Date.now()}`);
        const result = await res.json();

        if (result.status !== 'success') return;

        updateBlockUI(Boolean(result.is_blocked));

        const blockBtn = document.getElementById('btn-chat-block-toggle');
        if (blockBtn) {
            const shortName = currentChatUser ? currentChatUser.split(',')[0] : '';
            blockBtn.innerText = result.i_blocked ? `🔓 Unblock ${shortName}` : `🚫 Block ${shortName}`;
        }

        if (result.partner_last_active) {
            const textStr = timeSince(result.partner_last_active);
            const statusText = document.getElementById('chat-header-status-text');
            const statusDot = document.getElementById('chat-header-online-dot');
            if (statusText) statusText.innerText = textStr;
            if (statusDot) statusDot.style.background = textStr === 'Active now' ? '#22C55E' : '#cbd5e1';
        }

        const body = document.getElementById('chat-body');
        if (!body) return;
        body.innerHTML = '';

        const stampDiv = document.createElement('div');
        stampDiv.className = 'chat-match-stamp';
        stampDiv.innerHTML = `<span>♥ You matched with ${escapeHtml(currentChatUser)}</span>`;
        body.appendChild(stampDiv);

        if (Array.isArray(result.data) && result.data.length > 0) {
            result.data.forEach((msg) => {
                const div = document.createElement('div');
                div.className = `msg-bubble msg-${msg.type === 'sent' ? 'sent' : 'received'}`;

                if (msg.msg_type === 'image') {
                    const img = document.createElement('img');
                    img.src = safeImageUrl(msg.text);
                    img.alt = 'Chat attachment';
                    img.style.cssText = 'max-width: 200px; border-radius: 12px; cursor: pointer; display: block;';
                    img.addEventListener('click', () => window.open(img.src, '_blank', 'noopener'));
                    div.appendChild(img);
                } else {
                    const textNode = document.createElement('div');
                    textNode.textContent = msg.text;
                    div.appendChild(textNode);
                }

                const timeDiv = document.createElement('div');
                timeDiv.className = 'msg-time';
                timeDiv.textContent = msg.time;
                div.appendChild(timeDiv);

                body.appendChild(div);
            });
        }

        setTimeout(() => {
            body.scrollTop = body.scrollHeight;
        }, 50);
    } catch (e) {
        console.error('Load messages failed:', e);
    }
}

async function sendMessage() {
    const input = document.getElementById('chat-input-field');
    const text = input.value.trim();
    if (!text || !currentMatchId) return;

    input.value = '';

    try {
        const res = await fetch('api/send_message.php', {
            method: 'POST',
            headers: getCsrfHeaders({ 'Content-Type': 'application/json' }),
            body: JSON.stringify({ match_id: currentMatchId, message: text }),
        });
        const result = await res.json();

        if (result.status === 'success') {
            loadMessages();
        } else {
            alert('❌ Could not send message: ' + result.message);
        }
    } catch (e) {
        console.error('Send message error:', e);
    }
}

async function sendChatImage(input) {
    const file = input.files[0];
    if (!file || !currentMatchId) return;

    if (file.size > 5 * 1024 * 1024) {
        alert('❌ File size is too large (maximum 5MB)');
        input.value = '';
        return;
    }

    const formData = new FormData();
    formData.append('chat_image', file);
    formData.append('match_id', String(currentMatchId));
    input.value = '';

    try {
        const res = await fetch('api/send_chat_image.php', {
            method: 'POST',
            headers: getCsrfHeaders(),
            body: formData,
        });
        const result = await res.json();

        if (result.status === 'success') {
            loadMessages();
        } else {
            alert('❌ Failed to upload image: ' + result.message);
        }
    } catch (e) {
        console.error('Image upload error:', e);
    }
}

function handleChatKeyPress(e) {
    if (e.key === 'Enter') sendMessage();
}

function backFromChat() {
    clearInterval(chatRefreshInterval);
    nextScreen('app-messages');
    fetchChatListFromDB();
}

// ============================================================================
// Partner Profile Modal
// ============================================================================

async function viewPartnerProfile() {
    if (!currentPartnerId) return;
    const modal = document.getElementById('partner-profile-modal');
    modal.style.transform = 'translateY(0)';

    try {
        const res = await fetch(`api/profile.php?user_id=${encodeURIComponent(currentPartnerId)}`);
        const result = await res.json();

        if (result.status === 'success') {
            const u = result.data;
            const ageSuffix = u.age ? `, ${u.age}` : '';
            document.getElementById('p-name-age').innerText = `${u.display_name || 'User'}${ageSuffix}`;

            let workEduHtml = '';
            if (u.job_title) workEduHtml += `<div style="display:flex; align-items:center; gap:8px;"><span style="font-size:16px;">💼</span> ${escapeHtml(u.job_title)}</div>`;
            if (u.education) workEduHtml += `<div style="display:flex; align-items:center; gap:8px;"><span style="font-size:16px;">🎓</span> ${escapeHtml(u.education)}</div>`;
            document.getElementById('p-work-edu').innerHTML = workEduHtml || '<div style="font-size:14px; opacity:0.6;">No work/edu info</div>';

            document.getElementById('p-gender').innerHTML = u.gender
                ? `<span>👤</span> ${escapeHtml(u.gender)}`
                : '<span style="opacity:0.5;">Not specified</span>';

            let lookIcon = '🔍';
            if (u.looking_for) {
                if (u.looking_for.includes('Long-term')) lookIcon = '🤍';
                else if (u.looking_for.includes('casual')) lookIcon = '☕';
                else if (u.looking_for.includes('friends')) lookIcon = '👋';
            }
            document.getElementById('p-looking-for').innerHTML = u.looking_for
                ? `<span>${lookIcon}</span> ${escapeHtml(u.looking_for)}`
                : '<span style="opacity:0.5;">Open to anything</span>';

            document.getElementById('p-bio').innerText = u.bio || 'No bio added yet.';

            partnerPhotos = (Array.isArray(u.photos) && u.photos.length > 0) ? u.photos : [DEFAULT_AVATAR];
            currentPartnerPhotoIndex = 0;
            renderPartnerPhotos();

            const intHtml = (u.interests || [])
                .map((interest) => `<span style="background: white; border: 1px solid var(--border-color); color: var(--text-dark); padding: 8px 16px; border-radius: 20px; font-size: 13px; font-weight: 500; display: inline-block; box-shadow: 0 2px 4px rgba(0,0,0,0.02);">${escapeHtml(interest)}</span>`)
                .join('');
            document.getElementById('p-interests').innerHTML = intHtml || '<span style="color:var(--text-gray); font-size: 13px;">No interests added</span>';
        }
    } catch (e) {
        console.error('Load partner profile error:', e);
    }
}

function renderPartnerPhotos() {
    if (partnerPhotos.length === 0) return;
    const safeSrc = safeImageUrl(partnerPhotos[currentPartnerPhotoIndex]);
    document.getElementById('partner-photo-slider').innerHTML =
        `<img src="${escapeHtml(safeSrc)}" alt="Partner photo" style="width: 100%; height: 100%; object-fit: cover;">`;

    let dotsHtml = '';
    for (let i = 0; i < partnerPhotos.length; i++) {
        dotsHtml += `<div class="indicator-dash ${i === currentPartnerPhotoIndex ? 'active' : ''}" style="flex:1; height:4px; background:${i === currentPartnerPhotoIndex ? 'white' : 'rgba(255,255,255,0.4)'}; border-radius:2px;"></div>`;
    }
    document.getElementById('p-photo-indicators').innerHTML = dotsHtml;
}

function nextPartnerPhoto() {
    if (currentPartnerPhotoIndex < partnerPhotos.length - 1) {
        currentPartnerPhotoIndex++;
        renderPartnerPhotos();
    }
}

function prevPartnerPhoto() {
    if (currentPartnerPhotoIndex > 0) {
        currentPartnerPhotoIndex--;
        renderPartnerPhotos();
    }
}

function closePartnerProfile() {
    document.getElementById('partner-profile-modal').style.transform = 'translateY(100%)';
}

// ============================================================================
// Trust & Safety: Report, Block & Unblock
// ============================================================================

function toggleMenu(mode, event) {
    event.stopPropagation();
    const menuId = mode === 'discover' ? 'menu-discover' : 'menu-likes';
    const menu = document.getElementById(menuId);
    if (mode !== 'discover') document.getElementById('menu-discover')?.classList.remove('show');
    if (mode !== 'likes') document.getElementById('menu-likes')?.classList.remove('show');
    if (menu) menu.classList.toggle('show');
}

function toggleChatMenu(event) {
    event.stopPropagation();
    document.getElementById('menu-chat')?.classList.toggle('show');
}

function getTargetIdFromMode(mode) {
    if (mode === 'chat') return currentPartnerId;
    const dataArr = mode === 'discover' ? discoverData : likesData;
    const idx = mode === 'discover' ? discIdx : likeIdx;
    return dataArr[idx] ? dataArr[idx].id : null;
}

function alertReport(mode) {
    currentReportTargetId = getTargetIdFromMode(mode);
    currentReportMode = mode;
    if (!currentReportTargetId) return;

    document.querySelectorAll('#report-reason-list .radio-item').forEach((el) => {
        el.classList.remove('active');
        el.style.borderColor = 'var(--border-color)';
        el.style.background = 'white';
    });
    document.getElementById('report-details-input').value = '';

    const menuId = mode === 'discover' ? 'menu-discover' : (mode === 'likes' ? 'menu-likes' : 'menu-chat');
    document.getElementById(menuId)?.classList.remove('show');
    document.getElementById('report-modal').classList.add('active');
}

function closeReportModal() {
    document.getElementById('report-modal').classList.remove('active');
    currentReportTargetId = null;
}

function selectReportReason(el) {
    document.querySelectorAll('#report-reason-list .radio-item').forEach((i) => {
        i.style.borderColor = 'var(--border-color)';
        i.style.background = 'white';
        i.classList.remove('active');
    });
    el.classList.add('active');
    el.style.borderColor = 'var(--primary-pink)';
    el.style.background = 'rgba(225, 29, 72, 0.05)';
}

async function submitReport() {
    if (!currentReportTargetId) return;

    const activeReasonEl = document.querySelector('#report-reason-list .radio-item.active');
    if (!activeReasonEl) {
        alert('⚠️ Please select a reason for reporting.');
        return;
    }

    const reasonText = activeReasonEl.innerText.trim();
    const detailsText = document.getElementById('report-details-input').value.trim();

    try {
        const res = await fetch('api/action_user.php', {
            method: 'POST',
            headers: getCsrfHeaders({ 'Content-Type': 'application/json' }),
            body: JSON.stringify({
                action: 'report',
                target_user_id: currentReportTargetId,
                reason: reasonText,
                details: detailsText,
            }),
        });
        const result = await res.json();

        if (result.status === 'success') {
            closeReportModal();
            alert('✅ Report submitted successfully. Thank you for keeping AURI safe!');
            if (currentReportMode === 'discover' || currentReportMode === 'likes') {
                buttonSwipe(currentReportMode, false);
            }
        } else {
            alert('❌ Report failed: ' + result.message);
        }
    } catch (e) {
        console.error('Submit report error:', e);
        alert('❌ Connection error.');
    }
}

function alertBlock(mode) {
    currentBlockTargetId = getTargetIdFromMode(mode);
    currentBlockMode = mode;
    if (!currentBlockTargetId) return;

    const menuId = mode === 'discover' ? 'menu-discover' : (mode === 'likes' ? 'menu-likes' : 'menu-chat');
    document.getElementById(menuId)?.classList.remove('show');
    document.getElementById('block-confirm-modal').classList.add('active');
}

function closeBlockModal() {
    document.getElementById('block-confirm-modal').classList.remove('active');
}

async function submitBlock() {
    if (!currentBlockTargetId) return;

    try {
        const res = await fetch('api/action_user.php', {
            method: 'POST',
            headers: getCsrfHeaders({ 'Content-Type': 'application/json' }),
            body: JSON.stringify({
                action: 'block',
                target_user_id: currentBlockTargetId,
            }),
        });
        const result = await res.json();

        if (result.status === 'success') {
            closeBlockModal();
            alert('User blocked successfully.');
            fetchBlockedCount();

            if (currentBlockMode === 'chat') {
                loadMessages();
            } else if (currentBlockMode === 'discover' || currentBlockMode === 'likes') {
                buttonSwipe(currentBlockMode, false);
            }
        }
    } catch (e) {
        console.error('Block user error:', e);
    }
}

function handleBlockToggle() {
    const blockBtn = document.getElementById('btn-chat-block-toggle');
    if (blockBtn && blockBtn.innerText.includes('Unblock')) {
        submitUnblock();
    } else {
        alertBlock('chat');
    }
}

async function submitUnblock() {
    if (!currentPartnerId) return;
    try {
        const res = await fetch('api/action_user.php', {
            method: 'POST',
            headers: getCsrfHeaders({ 'Content-Type': 'application/json' }),
            body: JSON.stringify({ action: 'unblock', target_user_id: currentPartnerId }),
        });
        const result = await res.json();

        if (result.status === 'success') {
            updateBlockUI(false);
            document.getElementById('menu-chat')?.classList.remove('show');
            alert('✅ Unblocked! You can chat again.');
            fetchBlockedCount();
            loadMessages();
        }
    } catch (e) {
        console.error('Unblock failed:', e);
    }
}

async function showBlockedUsers() {
    document.getElementById('blocked-users-subpage').classList.add('active');
    const container = document.getElementById('blocked-list-container');
    container.innerHTML = '<p style="text-align:center; padding:40px; color:#999;">Loading list...</p>';

    try {
        const res = await fetch('api/blocked_users.php');
        const result = await res.json();

        if (result.status === 'success') {
            const items = result.data || [];
            const blockedCountEl = document.getElementById('blocked-users-count');
            if (blockedCountEl) blockedCountEl.innerText = String(items.length);

            if (items.length === 0) {
                container.innerHTML = '<div style="text-align:center; padding:60px 20px;"><div style="font-size:40px; margin-bottom:10px;">🍃</div><p style="color:#999; font-size:14px;">Your block list is empty.</p></div>';
                return;
            }

            container.innerHTML = items.map((user) => `
                <div class="blocked-user-card">
                    <div style="display:flex; align-items:center;">
                        <div class="blocked-user-avatar-wrap">
                            <img src="${escapeHtml(safeImageUrl(user.img))}" alt="${escapeHtml(user.name)}" style="width:100%; height:100%; object-fit:cover;">
                        </div>
                        <div class="blocked-user-info">
                            <span class="blocked-user-name">${escapeHtml(user.name)}</span>
                            <span class="blocked-user-status">Blocked</span>
                        </div>
                    </div>
                    <button onclick="unblockFromList(${Number(user.id)})" class="auri-btn-pink-small">Unblock</button>
                </div>
            `).join('');
        }
    } catch (e) {
        console.error('Fetch blocked list failed:', e);
    }
}

function closeBlockedList() {
    document.getElementById('blocked-users-subpage').classList.remove('active');
}

async function unblockFromList(targetId) {
    if (!confirm('Do you want to unblock this user?')) return;

    try {
        const res = await fetch('api/action_user.php', {
            method: 'POST',
            headers: getCsrfHeaders({ 'Content-Type': 'application/json' }),
            body: JSON.stringify({ action: 'unblock', target_user_id: Number(targetId) }),
        });
        const result = await res.json();

        if (result.status === 'success') {
            alert('User unblocked.');
            showBlockedUsers();
            if (currentMatchId) loadMessages();
        }
    } catch (e) {
        console.error('Unblock from list failed:', e);
    }
}

async function fetchBlockedCount() {
    try {
        const res = await fetch('api/blocked_users.php');
        const result = await res.json();
        if (result.status === 'success') {
            const countEl = document.getElementById('blocked-users-count');
            if (countEl) countEl.innerText = String((result.data || []).length);
        }
    } catch (e) {
        console.error('Fetch blocked count error:', e);
    }
}

// ============================================================================
// Profile, Stats & Settings Management
// ============================================================================

async function fetchUserStats() {
    try {
        const res = await fetch('api/stats.php');
        const result = await res.json();
        if (result.status === 'success') {
            document.getElementById('stat-likes-count').innerText = String(result.data.likes);
            document.getElementById('stat-matches-count').innerText = String(result.data.matches);
            document.getElementById('stat-chats-count').innerText = String(result.data.chats);
        }
    } catch (e) {
        console.error('Fetch user stats error:', e);
    }
}

function switchSettingsTab(tabId) {
    document.querySelectorAll('.settings-nav-item').forEach((el) => el.classList.remove('active'));
    document.getElementById('menu-' + tabId)?.classList.add('active');

    document.querySelectorAll('.settings-content-card').forEach((el) => el.classList.remove('active'));
    document.getElementById('set-' + tabId)?.classList.add('active');

    if (tabId === 'edit-profile' || tabId === 'discovery') {
        loadExistingProfileData();
    }
}

async function loadExistingProfileData() {
    try {
        const response = await fetch('api/profile.php');
        if (!response.ok) return;
        const result = await response.json();
        if (result.status !== 'success') return;

        const data = result.data;

        document.getElementById('edit-dname-input').value = data.display_name || '';
        document.getElementById('edit-about-input').value = data.bio || '';
        if (document.getElementById('edit-job-input')) document.getElementById('edit-job-input').value = data.job_title || '';
        if (document.getElementById('edit-edu-input')) document.getElementById('edit-edu-input').value = data.education || '';

        document.querySelectorAll('#edit-my-gender-list .select-item').forEach((el) => {
            el.classList.toggle('active', el.innerText.trim() === (data.gender || ''));
        });

        document.querySelectorAll('#edit-pref-show-list .select-item').forEach((el) => {
            el.classList.toggle('active', el.innerText.trim() === (data.pref_show_me || ''));
        });

        document.querySelectorAll('#edit-looking-for-list .select-item').forEach((el) => {
            const val = el.getAttribute('data-value') || el.innerText.trim();
            el.classList.toggle('active', Boolean(data.looking_for) && val === data.looking_for);
        });

        currentEditInterests = 0;
        document.querySelectorAll('#edit-interests-container .interest-pill').forEach((el) => {
            const hasInt = Array.isArray(data.interests) && data.interests.includes(el.innerText.trim());
            el.classList.toggle('active', hasInt);
            if (hasInt) currentEditInterests++;
        });

        for (let i = 1; i <= 6; i++) {
            const img = document.getElementById(`edit-preview-${i}`);
            if (img) {
                img.removeAttribute('src');
                img.style.opacity = '0';
                img.parentElement.classList.remove('has-image');
            }
        }

        if (Array.isArray(data.photos) && data.photos.length > 0) {
            data.photos.slice(0, 6).forEach((photoUrl, index) => {
                const img = document.getElementById(`edit-preview-${index + 1}`);
                if (img) {
                    img.src = safeImageUrl(photoUrl);
                    img.style.opacity = '1';
                    img.style.zIndex = '5';
                    img.parentElement.classList.add('has-image');
                }
            });

            myProfilePhotos = data.photos;
            myProfilePhotoIdx = 0;
            renderProfilePhotos();
        }

        if (data.pref_age_max) {
            const ageSlider = document.getElementById('edit-age-slider');
            const ageText = document.getElementById('settings-age-val');
            if (ageSlider) ageSlider.value = String(data.pref_age_max);
            if (ageText) ageText.innerText = '18 - ' + data.pref_age_max;
        }
        if (data.pref_distance) {
            const distSlider = document.getElementById('edit-dist-slider');
            const distText = document.getElementById('settings-dist-val');
            if (distSlider) distSlider.value = String(data.pref_distance);
            if (distText) distText.innerText = data.pref_distance + ' km';
        }
    } catch (e) {
        console.error('Error fetching profile data:', e);
    }
}

function selectEditItem(el, containerId) {
    document.querySelectorAll(`#${containerId} .select-item`).forEach((i) => i.classList.remove('active'));
    el.classList.add('active');
}

function toggleEditInterest(element) {
    if (element.classList.contains('active')) {
        element.classList.remove('active');
        currentEditInterests--;
    } else {
        if (currentEditInterests >= 5) {
            alert('You can select up to 5 interests.');
            return;
        }
        element.classList.add('active');
        currentEditInterests++;
    }
}

function previewEditPhotoGrid(input, imgId) {
    const file = input.files[0];
    if (file && file.type.startsWith('image/')) {
        const reader = new FileReader();
        reader.onload = function (e) {
            const imgElement = document.getElementById(imgId);
            imgElement.src = e.target.result;
            imgElement.style.opacity = '1';
            imgElement.style.zIndex = '5';
            input.parentElement.classList.add('has-image');
        };
        reader.readAsDataURL(file);
    }
}

async function saveProfile() {
    const interests = Array.from(document.querySelectorAll('#edit-interests-container .interest-pill.active'))
        .map((p) => p.innerText.trim());

    if (interests.length < 3 || interests.length > 5) {
        alert('⚠️ Please select between 3 and 5 interests.');
        return;
    }

    const myGenderEl = document.querySelector('#edit-my-gender-list .select-item.active');
    const prefShowEl = document.querySelector('#edit-pref-show-list .select-item.active');
    const lookingForEl = document.querySelector('#edit-looking-for-list .select-item.active');

    const photosArray = [];
    for (let i = 1; i <= 6; i++) {
        const imgEl = document.getElementById(`edit-preview-${i}`);
        const src = imgEl ? (imgEl.getAttribute('src') || '').trim() : '';
        if (src !== '') {
            photosArray.push(src);
        }
    }

    if (photosArray.length === 0) {
        alert('⚠️ Please upload at least 1 photo.');
        return;
    }

    const lookingForValue = lookingForEl
        ? (lookingForEl.getAttribute('data-value') || lookingForEl.innerText.trim())
        : '';

    const profileData = {
        display_name: document.getElementById('edit-dname-input').value.trim(),
        bio: document.getElementById('edit-about-input').value.trim(),
        job_title: (document.getElementById('edit-job-input')?.value || '').trim(),
        education: (document.getElementById('edit-edu-input')?.value || '').trim(),
        gender: myGenderEl ? myGenderEl.innerText.trim() : '',
        pref_show_me: prefShowEl ? prefShowEl.innerText.trim() : 'Everyone',
        looking_for: lookingForValue,
        interests,
        photos: photosArray,
    };

    try {
        const res = await fetch('api/update_profile.php', {
            method: 'POST',
            headers: getCsrfHeaders({ 'Content-Type': 'application/json' }),
            body: JSON.stringify(profileData),
        });
        const result = await res.json();

        if (result.status === 'success') {
            alert('🎉 Profile saved successfully!');
            document.getElementById('prof-name-text').innerText = profileData.display_name;
            document.getElementById('prof-about-text').innerText = profileData.bio || 'No bio yet';
            if (photosArray.length > 0) {
                myProfilePhotos = photosArray;
                myProfilePhotoIdx = 0;
                renderProfilePhotos();
                syncUserAvatars(photosArray[0]);
            }
            fetchProfilesFromDB();
            switchTab('profile');
        } else {
            alert('❌ Error: ' + result.message);
        }
    } catch (e) {
        console.error('Save profile error:', e);
        alert('❌ Connection failed.');
    }
}

async function saveDiscoverySettings() {
    const ageMax = document.getElementById('edit-age-slider').value;
    const distance = document.getElementById('edit-dist-slider').value;

    try {
        const res = await fetch('api/update_discovery.php', {
            method: 'POST',
            headers: getCsrfHeaders({ 'Content-Type': 'application/json' }),
            body: JSON.stringify({
                pref_age_max: Number(ageMax),
                pref_distance: Number(distance),
            }),
        });
        const result = await res.json();

        if (result.status === 'success') {
            alert('🎉 Discovery settings updated!');
            discIdx = 0;
            fetchProfilesFromDB();
        } else {
            alert('❌ Error: ' + result.message);
        }
    } catch (e) {
        console.error('Save discovery settings error:', e);
        alert('❌ Connection failed.');
    }
}

function renderProfilePhotos() {
    const imgEl = document.getElementById('main-profile-img');
    const indContainer = document.getElementById('profile-indicators');
    if (!imgEl || !indContainer || myProfilePhotos.length === 0) return;

    imgEl.src = safeImageUrl(myProfilePhotos[myProfilePhotoIdx]);
    indContainer.innerHTML = '';

    if (myProfilePhotos.length > 1) {
        myProfilePhotos.forEach((_, i) => {
            const dash = document.createElement('div');
            dash.className = 'indicator-dash' + (i === myProfilePhotoIdx ? ' active' : '');
            indContainer.appendChild(dash);
        });
    }
}

function changeProfilePhoto(dir, event) {
    if (event) event.stopPropagation();
    if (myProfilePhotos.length <= 1) return;
    if (dir === 'next' && myProfilePhotoIdx < myProfilePhotos.length - 1) myProfilePhotoIdx++;
    if (dir === 'prev' && myProfilePhotoIdx > 0) myProfilePhotoIdx--;
    renderProfilePhotos();
}

// ============================================================================
// Geolocation (with Bangkok Demo Fallback)
// ============================================================================

function requestUserLocation() {
    const fallbackLat = 13.74682;
    const fallbackLng = 100.5346;

    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(
            (position) => {
                sendLocationToDB(position.coords.latitude, position.coords.longitude);
            },
            () => {
                sendLocationToDB(fallbackLat, fallbackLng);
            },
            { timeout: 5000 }
        );
    } else {
        sendLocationToDB(fallbackLat, fallbackLng);
    }
}

async function sendLocationToDB(lat, lng) {
    try {
        await fetch('api/update_location.php', {
            method: 'POST',
            headers: getCsrfHeaders({ 'Content-Type': 'application/json' }),
            body: JSON.stringify({ lat, lng }),
        });
    } catch (e) {
        console.error('Failed to save location:', e);
    }
}
