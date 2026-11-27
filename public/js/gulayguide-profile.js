/**
 * GulayGuideAI Profile Page JS
 * Handles form interactions and user interactions
 */

/**
 * Toast notification function
 * @param {string} msg - Message to display
 * @param {string} type - Type of notification ('success', 'error', etc.)
 */
function toast(msg, type = 'success') {
  const notification = document.createElement('div');
  notification.className = `toast toast-${type} toast-dynamic`;

  const icon = document.createElement('span');
  icon.setAttribute('aria-hidden', 'true');
  icon.textContent = type === 'error' ? '!' : '✓';

  const message = document.createElement('span');
  message.className = 'toast-message';
  message.textContent = msg;

  notification.append(icon, message);

  document.body.appendChild(notification);

  setTimeout(() => {
    notification.classList.add('is-leaving');
    setTimeout(() => notification.remove(), 300);
  }, 3000);
}

/**
 * Toggle password visibility
 * @param {string} id - ID of the password input field
 * @param {HTMLElement} icon - The icon element to update
 */
function togglePw(id, icon) {
  const inp = document.getElementById(id);
  if (!inp) return;
  inp.type = inp.type === 'password' ? 'text' : 'password';
  icon.textContent = inp.type === 'password' ? '👁' : '🙈';
}

function initGulayguideProfile() {
  initializeFormHandlers();
  initializeEnvironmentOptions();
  initializeVegetableTags();
  initializeEditMode();
  initializeProfilePage();
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', initGulayguideProfile);
} else {
  initGulayguideProfile();
}

/**
 * Initialize profile page/global behaviours (sidebar, modals, region-city, avatar upload)
 */
function initializeProfilePage() {
  const root = document.getElementById('profileApp');
  const sidebar = document.getElementById('sidebar');
  const toggle = document.getElementById('sidebarToggle') || document.querySelector('#profileApp .btn-toggle');
  const deleteModal = document.getElementById('deleteModal');
  const deleteAccountBtn = document.getElementById('deleteAccountBtn');
  const cancelDeleteBtn = document.getElementById('cancelDeleteBtn');
  const confirmDeleteBtn = document.getElementById('confirmDeleteBtn');
  const deleteAccountForm = document.getElementById('deleteAccountForm');
  const confirmPassword = document.getElementById('confirmPassword');
  const confirmCheckbox = document.getElementById('confirmCheckbox');
  const passwordError = document.getElementById('passwordError');
  const profileForm = document.getElementById('profileForm');
  const emailField = profileForm ? profileForm.querySelector('input[name="email"]') : null;
  const nameField = profileForm ? profileForm.querySelector('input[name="name"]') : null;

  const mainPanel = document.querySelector('.right-panel');
  const existingRegion = mainPanel?.dataset.existingRegion || '';
  const existingCity = mainPanel?.dataset.existingCity || '';
  const uploadAvatarUrl = mainPanel?.dataset.uploadAvatarUrl || '';
  const verifyDeletePasswordUrl = mainPanel?.dataset.verifyDeletePasswordUrl || '';
  const sendMfaVerificationEmailUrl = mainPanel?.dataset.sendMfaVerificationEmailUrl || '';

  const retakeSurveyBtn = document.getElementById('retakeSurveyBtn');
  const retakeModal = document.getElementById('retakeModal');
  const cancelRetakeBtn = document.getElementById('cancelRetakeBtn');
  const confirmRetakeBtn = document.getElementById('confirmRetakeBtn');
  const mfaActionBtn = document.getElementById('mfaActionBtn');
  const mfaActionInput = document.getElementById('mfaActionInput');
  const mfaStatus = document.getElementById('mfaStatus');
  const mfaDesc = document.getElementById('mfaDesc');
  const verifyEmailBtn = document.getElementById('verifyEmailBtn');

  // sidebar toggle - handled by global sidebar.js
  // function toggleSidebar() {
  //   sidebar?.classList.toggle('visible');
  //   root?.classList.toggle('sidebar-open');
  // }

  // if (toggle) {
  //   toggle.addEventListener('click', (e) => {
  //     e.stopPropagation();
  //     toggleSidebar();
  //   });
  // }

  // if (root) {
  //   root.addEventListener('click', (e) => {
  //     const isClickInsideSidebar = sidebar?.contains(e.target);
  //     const isClickOnToggle = toggle?.contains(e.target);
  //     const isSidebarOpen = sidebar?.classList.contains('visible');

  //     if (!isClickInsideSidebar && !isClickOnToggle && isSidebarOpen) {
  //       toggleSidebar();
  //     }
  //   });
  // }

  // sidebar?.querySelectorAll('.nav-link').forEach(link => {
  //   link.addEventListener('click', () => {
  //     if (sidebar.classList.contains('visible')) {
  //       toggleSidebar();
  //     }
  //   });
  // });

  // Delete Account Modal Logic
  if (deleteAccountBtn) {
    deleteAccountBtn.addEventListener('click', () => {
      if (!deleteModal) return;
      deleteModal.style.display = 'flex';
      if (confirmPassword) confirmPassword.value = '';
      if (confirmCheckbox) confirmCheckbox.checked = false;
      if (passwordError) passwordError.style.display = 'none';
    });
  }

  cancelDeleteBtn?.addEventListener('click', () => {
    if (!deleteModal) return;
    deleteModal.style.display = 'none';
  });

  deleteModal?.addEventListener('click', (e) => {
    if (e.target === deleteModal) {
      deleteModal.style.display = 'none';
    }
  });

  window.openDeleteModal = function() {
    if (!deleteModal) return;
    deleteModal.style.display = 'flex';
    if (confirmPassword) confirmPassword.value = '';
    if (confirmCheckbox) confirmCheckbox.checked = false;
    if (passwordError) passwordError.style.display = 'none';
  };

  window.closeDeleteModal = function() {
    if (!deleteModal) return;
    deleteModal.style.display = 'none';
  };

  window.handleConfirmDelete = async function() {
    if (!deleteAccountForm) return;
    const hasPassword = !!confirmPassword;

    if (hasPassword) {
      if (!confirmPassword.value.trim()) {
        passwordError.textContent = 'Password is required';
        passwordError.style.display = 'block';
        return;
      }

      if (deletePasswordInput) {
        deletePasswordInput.value = confirmPassword.value;
      }

      if (!verifyDeletePasswordUrl) {
        console.warn('verifyDeletePasswordUrl not set');
      } else {
        try {
          const response = await fetch(verifyDeletePasswordUrl, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify({ password: confirmPassword.value })
          });

          const data = await response.json();
          if (!data.valid) {
            passwordError.textContent = 'Invalid password';
            passwordError.style.display = 'block';
            return;
          }
        } catch (error) {
          console.error('Error:', error);
          passwordError.textContent = 'An error occurred. Please try again.';
          passwordError.style.display = 'block';
          return;
        }
      }
    } else {
      if (!confirmCheckbox.checked) {
        appAlert('Please check the confirmation box to proceed');
        return;
      }
    }

    deleteAccountForm.submit();
  };

  if (mfaActionBtn && mfaActionInput && mfaStatus && mfaDesc) {
    mfaActionBtn.addEventListener('click', (e) => {
      e.preventDefault();
      // Check if MFA is currently enabled (value is 'enable')
      const isCurrentlyEnabled = mfaActionInput.value === 'enable';
      const willEnable = !isCurrentlyEnabled;
      
      // Set the hidden input to the new state
      mfaActionInput.value = willEnable ? 'enable' : 'disable';
      
      // Submit the form if it exists
      if (securityForm) {
        securityForm.submit();
      } else {
        // Fallback UI update
        mfaActionBtn.textContent = willEnable ? 'Disable MFA' : 'Enable MFA';
        mfaStatus.textContent = willEnable ? 'Enabled' : 'Disabled';
        mfaDesc.textContent = willEnable
          ? 'Your account has an extra verification step.'
          : 'Add MFA to help keep your account secure.';
      }
    });
  }

  if (verifyEmailBtn) {
    verifyEmailBtn.addEventListener('click', async (e) => {
      e.preventDefault();
      verifyEmailBtn.disabled = true;
      verifyEmailBtn.textContent = 'Sending...';
      try {
        const response = await fetch(sendMfaVerificationEmailUrl, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
          },
        });
        const data = await response.json();
        verifyEmailBtn.disabled = false;
        verifyEmailBtn.textContent = 'Verify Email';
        if (response.ok) {
          toast(data.message || 'Verification code sent!');
          if (data.redirect) {
            setTimeout(() => window.location.href = data.redirect, 1500);
          }
        } else {
          toast(data.message || 'Failed to send verification code.', 'error');
        }
      } catch (error) {
        verifyEmailBtn.disabled = false;
        verifyEmailBtn.textContent = 'Verify Email';
        toast('Error sending verification code.', 'error');
        console.error('Error:', error);
      }
    });
  }

  // Retake Survey Confirmation Modal Logic
  if (retakeSurveyBtn) {
    retakeSurveyBtn.addEventListener('click', (e) => {
      e.preventDefault();
      if (!retakeModal) return;
      retakeModal.style.display = 'flex';
    });
  }

  cancelRetakeBtn?.addEventListener('click', () => {
    if (!retakeModal) return;
    retakeModal.style.display = 'none';
  });

  retakeModal?.addEventListener('click', (e) => {
    if (e.target === retakeModal) {
      retakeModal.style.display = 'none';
    }
  });

  confirmRetakeBtn?.addEventListener('click', async () => {
    if (!retakeSurveyBtn || !retakeModal) return;
    const url = retakeSurveyBtn.dataset.retakeUrl;
    if (!url) return;
    window.ActionState?.lock(confirmRetakeBtn, 'Opening...');

    try {
      const response = await fetch(url, {
        method: 'GET',
        headers: {
          'X-Requested-With': 'XMLHttpRequest',
          'Accept': 'application/json'
        }
      });

      if (!response.ok) {
        const errorText = await response.text();
        const msg = 'Failed to retake survey. Please try again.';
        if (typeof toast === 'function') toast(msg);
        else appAlert(msg);
        console.error('Retake survey failed:', response.status, errorText);
        window.ActionState?.unlock(confirmRetakeBtn);
        return;
      }

      const data = await response.json();
      if (!data.success) {
        const msg = data.error || 'Failed to retake survey. Please try again.';
        if (typeof toast === 'function') toast(msg);
        else appAlert(msg);
        window.ActionState?.unlock(confirmRetakeBtn);
        return;
      }

      if (data.message) {
        localStorage.setItem('retakeMessage', data.message);
      }

      window.location.href = data.redirect || url;
    } catch (err) {
      window.ActionState?.unlock(confirmRetakeBtn);
      const msg = 'Unable to connect to server. Please try again later.';
      if (typeof toast === 'function') toast(msg);
      else appAlert(msg);
      console.error('Retake survey error:', err);
    }
  });

  const deletePasswordInput = document.getElementById('deletePasswordInput');

  confirmDeleteBtn?.addEventListener('click', async () => {
    if (!deleteAccountForm) return;
    const hasPassword = !!confirmPassword;

    if (hasPassword) {
      if (!confirmPassword.value.trim()) {
        passwordError.textContent = 'Password is required';
        passwordError.style.display = 'block';
        return;
      }

      if (!verifyDeletePasswordUrl) {
        console.warn('verifyDeletePasswordUrl not set');
      } else {
        try {
          const response = await fetch(verifyDeletePasswordUrl, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify({ password: confirmPassword.value })
          });

          const data = await response.json();
          if (!data.valid) {
            passwordError.textContent = 'Invalid password';
            passwordError.style.display = 'block';
            return;
          }
        } catch (error) {
          console.error('Error:', error);
          passwordError.textContent = 'An error occurred. Please try again.';
          passwordError.style.display = 'block';
          return;
        }
      }

      if (deletePasswordInput) {
        deletePasswordInput.value = confirmPassword.value;
      }
    } else {
      if (!confirmCheckbox.checked) {
        appAlert('Please check the confirmation box to proceed');
        return;
      }
    }

    deleteAccountForm.submit();
  });

  if (emailField && mainPanel?.dataset.isGoogleUser === 'true') {
    emailField.readOnly = true;
    emailField.title = 'Email is managed by Google sign-in and cannot be updated here';
    emailField.classList.add('input-readonly');
  }

  // Validation for profile form before JS submit
  if (profileForm) {
    profileForm.addEventListener('submit', (event) => {
      if (!nameField.value.trim()) {
        event.preventDefault();
        appAlert('Please enter a display name.');
        nameField.focus();
        return;
      }

      if (!emailField.value.trim()) {
        event.preventDefault();
        appAlert('Please enter a valid email address.');
        emailField.focus();
        return;
      }

    });
  }

  const securityForm = document.getElementById('securityForm');
  const securityNewPassword = document.getElementById('new_password');
  const securityConfirmPassword = document.getElementById('new_password_confirmation');
  const newPasswordError = document.getElementById('newPasswordError');
  const confirmPasswordError = document.getElementById('confirmPasswordError');

  function setSecurityError(element, message) {
    if (!element) return;
    element.textContent = message;
    element.classList.add('show');
  }

  function clearSecurityError(element) {
    if (!element) return;
    element.textContent = '';
    element.classList.remove('show');
  }

  const passwordRequirementsElement = document.getElementById('passwordRequirements');

  function getPasswordRequirements() {
    return {
      length: password => password.length >= 8,
      lowercase: password => /[a-z]/.test(password),
      uppercase: password => /[A-Z]/.test(password),
      number: password => /[0-9]/.test(password),
      special: password => /[!@#$%^&*(),.?":{}|<>\[\]\\/~`\-_=+;]/.test(password),
    };
  }

  function updatePasswordRequirementStates() {
    if (!passwordRequirementsElement || !securityNewPassword) return;
    const password = securityNewPassword.value;
    const requirements = getPasswordRequirements();

    Array.from(passwordRequirementsElement.querySelectorAll('.requirement-item')).forEach(item => {
      const key = item.dataset.requirement;
      const isValid = key && requirements[key] ? requirements[key](password) : false;
      item.classList.toggle('valid', isValid);
      item.classList.toggle('invalid', !isValid);
      const icon = item.querySelector('.requirement-icon');
      if (icon) {
        icon.textContent = isValid ? '✔' : '•';
      }
    });
  }

  function validateNewPassword() {
    if (!securityNewPassword) return true;
    const password = securityNewPassword.value.trim();
    const requirements = getPasswordRequirements();
    const valid = Object.values(requirements).every(fn => fn(password));

    if (!password) {
      setSecurityError(newPasswordError, 'Please enter a new password.');
      return false;
    }

    if (!valid) {
      setSecurityError(newPasswordError, 'Password does not meet all requirements.');
      return false;
    }

    clearSecurityError(newPasswordError);
    return true;
  }

  function validateConfirmPassword() {
    if (!securityConfirmPassword) return true;
    const password = securityNewPassword ? securityNewPassword.value.trim() : '';
    const confirmPassword = securityConfirmPassword.value.trim();

    if (!confirmPassword) {
      setSecurityError(confirmPasswordError, 'Please confirm your new password.');
      return false;
    }

    if (password !== confirmPassword) {
      setSecurityError(confirmPasswordError, 'Passwords do not match.');
      return false;
    }

    clearSecurityError(confirmPasswordError);
    return true;
  }

  function updateSecurityValidation() {
    if (!securityNewPassword && !securityConfirmPassword) return;
    validateNewPassword();
    if (securityConfirmPassword && securityConfirmPassword.value.trim()) {
      validateConfirmPassword();
    }
  }

  securityNewPassword?.addEventListener('input', () => {
    // Clear MFA action when user starts typing password (they're changing password, not toggling MFA)
    if (mfaActionInput) {
      mfaActionInput.value = '';
    }
    updatePasswordRequirementStates();
    validateNewPassword();
    if (securityConfirmPassword?.value.trim()) {
      validateConfirmPassword();
    }
  });

  securityConfirmPassword?.addEventListener('input', () => {
    // Clear MFA action when user starts typing password
    if (mfaActionInput) {
      mfaActionInput.value = '';
    }
    validateConfirmPassword();
  });

  updatePasswordRequirementStates();

  if (securityForm) {
    securityForm.addEventListener('submit', (event) => {
      if (!securityNewPassword || !securityConfirmPassword) {
        return;
      }

      // Determine if this is a password change request or MFA toggle request
      const isPasswordChange = securityNewPassword.value.trim() || securityConfirmPassword.value.trim();
      const isMfaToggleOnly = mfaActionInput && mfaActionInput.value && !isPasswordChange;

      // If it's a password change, validate password fields
      if (isPasswordChange) {
        const validPassword = validateNewPassword();
        const validConfirm = validateConfirmPassword();

        if (!validPassword || !validConfirm) {
          event.preventDefault();
          if (!validPassword) {
            securityNewPassword.focus();
          } else {
            securityConfirmPassword.focus();
          }
        }
        return;
      }

      // If it's an MFA toggle only, don't validate passwords
      if (isMfaToggleOnly) {
        clearSecurityError(newPasswordError);
        clearSecurityError(confirmPasswordError);
        return;
      }
    });
  }

  // Region/Province or City cascading dropdown population
  const locationDataElement = document.getElementById('philippineLocationData');
  let regionData = {};

  try {
    const parsedRegionData = JSON.parse(locationDataElement?.textContent || '{}');
    regionData = Object.fromEntries(
      Object.entries(parsedRegionData).map(([regionCode, details]) => [
        regionCode,
        Array.isArray(details.locations) ? details.locations : []
      ])
    );
  } catch (error) {
    console.error('Unable to load Philippine location data.', error);
  }

  const regionSelect = document.getElementById('regionSelect');
  const citySelect = document.getElementById('citySelect');

  const populateProvinceCityOptions = (selectedRegion, preferredLocation = '') => {
    if (!citySelect) return;
    citySelect.innerHTML = '<option value="" disabled selected hidden>Select Province or City</option>';

    if (selectedRegion && regionData[selectedRegion]) {
      regionData[selectedRegion].forEach(location => {
        const option = document.createElement('option');
        option.value = location;
        option.textContent = location;
        citySelect.appendChild(option);
      });

      if (preferredLocation && regionData[selectedRegion].includes(preferredLocation)) {
        citySelect.value = preferredLocation;
      }
    }

    citySelect.disabled = !selectedRegion || Boolean(regionSelect?.disabled);
  };

  regionSelect?.addEventListener('change', (event) => {
    populateProvinceCityOptions(event.target.value, event.detail?.preferredLocation || '');
    clearLocationFieldError(regionSelect, document.getElementById('regionError'));
    clearLocationFieldError(citySelect, document.getElementById('cityError'));
  });

  citySelect?.addEventListener('change', () => {
    clearLocationFieldError(citySelect, document.getElementById('cityError'));
  });

  if (existingRegion && regionSelect) {
    regionSelect.value = existingRegion;
    populateProvinceCityOptions(regionSelect.value, existingCity);
  } else {
    populateProvinceCityOptions('');
  }

  // Avatar upload handling
  const avatarUpload = document.getElementById('avatarUpload');
  const avatarDisplay = document.getElementById('avatarDisplay');

  avatarUpload?.addEventListener('change', async (e) => {
    const file = e.target.files[0];
    if (!file) return;

    if (!file.type.startsWith('image/')) {
      appAlert('Please select a valid image file.');
      return;
    }

    if (file.size > 5 * 1024 * 1024) {
      appAlert('File size must be less than 5MB.');
      return;
    }

    if (!uploadAvatarUrl) {
      appAlert('Avatar upload URL not configured.');
      return;
    }

    const formData = new FormData();
    formData.append('avatar', file);
    formData.append('_token', document.querySelector('meta[name="csrf-token"]').getAttribute('content'));

    try {
      const response = await fetch(uploadAvatarUrl, {
        method: 'POST',
        body: formData
      });
      const data = await response.json();

      if (data.success) {
        const reader = new FileReader();
        reader.onload = (event) => {
          avatarDisplay.innerHTML = `<img src="${event.target.result}" style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover;">`;
        };
        reader.readAsDataURL(file);
        appAlert('Profile picture uploaded successfully!');
      } else {
        appAlert('Error uploading file: ' + (data.message || 'Unknown error'));
      }
    } catch (error) {
      console.error('Upload error:', error);
      appAlert('Error uploading file. Please try again.');
    }

    avatarUpload.value = '';
  });
}

/**
 * Initialize edit mode toggle
 */
function initializeEditMode() {
  const editBtn = document.getElementById('editProfileBtn');
  const saveBar = document.getElementById('saveBar');
  const cancelBtn = document.getElementById('cancelBtn');
  const profileForm = document.getElementById('profileForm');

  // If the page does not contain profile edit controls, skip this initializer.
  if (!editBtn || !saveBar || !cancelBtn || !profileForm) {
    return;
  }

  // Initially disable all profile inputs before the user enters edit mode.
  setFormReadOnly(true);

  editBtn.addEventListener('click', function() {
    setFormReadOnly(false);
    editBtn.style.display = 'none';
    saveBar.style.display = 'flex';
  });

  cancelBtn.addEventListener('click', function() {
    profileForm.reset();
    const regionSelect = document.getElementById('regionSelect');
    const initialLocation = document.querySelector('.right-panel')?.dataset.existingCity || '';
    regionSelect?.dispatchEvent(new CustomEvent('change', {
      detail: { preferredLocation: initialLocation }
    }));
    setFormReadOnly(true);
    editBtn.style.display = 'inline-block';
    saveBar.style.display = 'none';
  });
}

/**
 * Set form inputs to readonly or editable
 */
function setFormReadOnly(readOnly) {
  const inputs = document.querySelectorAll('#personalDetailsGrid input:not([type="email"]), #personalDetailsGrid select, #locationGrid input, #locationGrid select');
  const regionSelect = document.getElementById('regionSelect');
  const citySelect = document.getElementById('citySelect');
  
  inputs.forEach(input => {
    if (readOnly) {
      input.setAttribute('readonly', 'readonly');
      if (input.tagName === 'SELECT') {
        input.setAttribute('disabled', 'disabled');
      }
    } else {
      input.removeAttribute('readonly');
      if (input.tagName === 'SELECT') {
        input.removeAttribute('disabled');
      }
    }
  });

  if (citySelect) {
    citySelect.disabled = readOnly || !regionSelect?.value;
  }
}

function setLocationFieldError(field, errorElement, message) {
  if (!field || !errorElement) return;
  field.setAttribute('aria-invalid', 'true');
  errorElement.textContent = message;
  errorElement.classList.add('show');
}

function clearLocationFieldError(field, errorElement) {
  if (!field || !errorElement) return;
  field.removeAttribute('aria-invalid');
  errorElement.textContent = '';
  errorElement.classList.remove('show');
}

function validateProfileLocation() {
  const regionSelect = document.getElementById('regionSelect');
  const citySelect = document.getElementById('citySelect');
  const regionError = document.getElementById('regionError');
  const cityError = document.getElementById('cityError');

  clearLocationFieldError(regionSelect, regionError);
  clearLocationFieldError(citySelect, cityError);

  if (!regionSelect?.value) {
    setLocationFieldError(regionSelect, regionError, 'Please select a region.');
    regionSelect?.focus();
    return false;
  }

  if (!citySelect?.value) {
    setLocationFieldError(citySelect, cityError, 'Please select a province or city.');
    citySelect?.focus();
    return false;
  }

  return true;
}

/**
 * Initialize form submission handlers
 */
function initializeFormHandlers() {
  const profileForm = document.getElementById('profileForm');

  if (profileForm) {
    profileForm.addEventListener('submit', function(e) {
      e.preventDefault();

      if (!validateProfileLocation()) {
        return;
      }

      handleFormSubmit(this);
    });
  }
}

/**
 * Handle environment option selection
 */
function initializeEnvironmentOptions() {
  const envOptions = document.querySelectorAll('.env-option input[type="radio"]');

  envOptions.forEach(option => {
    option.addEventListener('change', function() {
      // Update any dependent fields or UI based on selection
      const selectedValue = this.value;
      console.log('Environment selected:', selectedValue);
    });
  });
}

/**
 * Handle vegetable tag selection
 */
function initializeVegetableTags() {
  const vegTags = document.querySelectorAll('.veg-tag input[type="checkbox"]');

  vegTags.forEach(tag => {
    tag.addEventListener('change', function() {
      const tagLabel = this.parentElement.querySelector('span');
      console.log('Vegetable toggled:', tagLabel.textContent, this.checked);
    });
  });
}

/**
 * Collect and submit form data
 */
async function handleFormSubmit(form) {
  const formData = new FormData(form);
  const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
  const submitButton = form.querySelector('button[type="submit"], input[type="submit"]');
  window.ActionState?.lock(submitButton, 'Saving...');

  try {
    const response = await fetch(form.action, {
      method: 'POST',
      headers: {
        'X-CSRF-TOKEN': csrfToken,
        'Accept': 'application/json'
      },
      body: formData
    });

    if (response.ok) {
      const data = await response.json();
      showSuccessMessage(data.success ? 'Profile updated successfully!' : (data.message || 'Profile updated.'));
      // Hide save bar and show edit button after successful save
      document.getElementById('saveBar').style.display = 'none';
      document.getElementById('editProfileBtn').style.display = 'inline-block';
      setFormReadOnly(true);
      setTimeout(() => {
        window.location.reload();
      }, 1000);
    } else if (response.status === 422) {
      window.ActionState?.unlock(submitButton);
      const data = await response.json();
      const errors = data.errors || {};
      const regionSelect = document.getElementById('regionSelect');
      const citySelect = document.getElementById('citySelect');

      if (errors.region?.[0]) {
        setLocationFieldError(regionSelect, document.getElementById('regionError'), errors.region[0]);
      }

      if (errors.city?.[0]) {
        setLocationFieldError(citySelect, document.getElementById('cityError'), errors.city[0]);
      }

      const otherMessages = Object.entries(errors)
        .filter(([field]) => !['region', 'city'].includes(field))
        .flatMap(([, messages]) => messages);

      if (otherMessages.length) {
        appAlert('Validation errors:\n' + otherMessages.join('\\n'));
      } else {
        (errors.region ? regionSelect : citySelect)?.focus();
      }
    } else {
      window.ActionState?.unlock(submitButton);
      const data = await response.json();
      appAlert('Update failed: ' + (data.message || response.statusText));
    }
  } catch (error) {
    window.ActionState?.unlock(submitButton);
    console.error('Profile save error', error);
    appAlert('Unable to save profile. Please try again.');
  }
}

/**
 * Show temporary success message
 */
function showSuccessMessage(message) {
  // Create temporary success element
  const successEl = document.createElement('div');
  successEl.style.cssText = `
    position: fixed;
    top: 20px;
    right: 20px;
    background: #2d5a3d;
    color: white;
    padding: 1rem 1.5rem;
    border-radius: 8px;
    box-shadow: 0 4px 16px rgba(0,0,0,0.15);
    z-index: 9999;
    animation: slideIn 0.3s ease-out;
  `;
  successEl.textContent = message;
  document.body.appendChild(successEl);

  // Auto-remove after 3 seconds
  setTimeout(() => {
    successEl.style.animation = 'slideOut 0.3s ease-out';
    setTimeout(() => successEl.remove(), 300);
  }, 3000);
}

// Add animation styles
const style = document.createElement('style');
style.textContent = `
  @keyframes slideIn {
    from {
      transform: translateX(400px);
      opacity: 0;
    }
    to {
      transform: translateX(0);
      opacity: 1;
    }
  }

  @keyframes slideOut {
    from {
      transform: translateX(0);
      opacity: 1;
    }
    to {
      transform: translateX(400px);
      opacity: 0;
    }
  }
`;
document.head.appendChild(style);
