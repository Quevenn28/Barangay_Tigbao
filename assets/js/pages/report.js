(function (window, document) {
  'use strict';
  document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('[data-issue-report-form]');
    if (!form) return;
    const description = form.querySelector('[name="description"]');
    const location = form.querySelector('[name="location"]');
    const imageInput = document.getElementById('img_input');
    const preview = document.getElementById('img_preview_el');
    const placeholder = document.getElementById('img_placeholder');
    const imageStatus = document.getElementById('image_status');
    const removeImage = document.querySelector('[data-image-remove]');
    const locationButton = document.querySelector('[data-location-action]');
    const status = document.getElementById('loc_status');
    const latitude = document.getElementById('lat_input');
    const longitude = document.getElementById('lng_input');
    let imageVersion = 0;
    let locationVersion = 0;
    function count() {
      const output = document.getElementById('char_count');
      if (description && output) output.textContent = `${description.value.length} characters`;
    }
    description?.addEventListener('input', count);
    count();
    // Native label/input handles pointer activation, even without this script.
    document.querySelector('[data-image-picker]')?.addEventListener('keydown', event => {
      if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); imageInput.click(); }
    });
    function clearPreview() {
      preview.removeAttribute('src'); preview.style.display = 'none';
      placeholder.hidden = false;
    }
    removeImage?.addEventListener('click', () => {
      imageVersion++; imageInput.value = ''; imageInput.setCustomValidity('');
      clearPreview(); removeImage.hidden = true; imageStatus.textContent = 'Photo removed.';
    });
    imageInput?.addEventListener('change', () => {
      const version = ++imageVersion;
      const file = imageInput.files?.[0];
      clearPreview(); imageInput.setCustomValidity(''); removeImage.hidden = !file;
      if (!file) { imageStatus.textContent = 'No photo selected.'; return; }
      const validType = ['image/jpeg', 'image/png', 'image/webp'].includes(file.type)
        || (!file.type && /\.(jpe?g|png|webp)$/i.test(file.name));
      const error = !validType ? 'Choose JPG, PNG or WebP. Convert HEIC/HEIF photos to JPG first.'
        : file.size > 5 * 1024 * 1024 ? 'This photo is larger than 5 MB. Choose a smaller image.'
        : file.size === 0 ? 'This photo is empty. Choose another image.' : '';
      if (error) { imageInput.setCustomValidity(error); imageStatus.textContent = error; return; }
      imageStatus.textContent = `${file.name} selected (${(file.size / 1024 / 1024).toFixed(2)} MB).`;
      const reader = new window.FileReader();
      reader.addEventListener('load', event => {
        if (version !== imageVersion) return;
        preview.src = event.target.result; preview.style.display = 'block'; placeholder.hidden = true;
      });
      reader.addEventListener('error', () => {
        if (version !== imageVersion) return;
        const message = 'Unable to read this photo. Select it again or choose another image.';
        imageInput.setCustomValidity(message); imageStatus.textContent = message;
      });
      reader.readAsDataURL(file);
    });
    if (latitude.value && longitude.value) status.textContent = 'Previously captured coordinates retained. You can update or remove them.';
    document.querySelector('[data-location-clear]')?.addEventListener('click', () => {
      locationVersion++; latitude.value = ''; longitude.value = ''; locationButton.disabled = false;
      status.textContent = 'Captured coordinates removed. Enter the issue address or landmark.';
    });
    locationButton?.addEventListener('click', () => {
      if (window.isSecureContext === false) {
        status.textContent = 'Location requires HTTPS (or localhost on this device). Open the HTTPS site, or enter an address/landmark manually.';
        return;
      }
      if (!window.navigator.geolocation) {
        status.textContent = 'This browser cannot provide location. Enter the address or landmark manually.';
        return;
      }
      const version = ++locationVersion;
      locationButton.disabled = true; status.textContent = 'Getting location… allow access if prompted.';
      const fail = error => {
        if (version !== locationVersion) return;
        locationButton.disabled = false;
        const reasons = {
          1: 'Location access was denied. Allow Location in this site’s browser permissions and enable device Location Services, then try again.',
          2: 'Your device could not find its location. Enable Location Services, try near a window, or enter an address manually.',
          3: 'Location request timed out. Try again or enter the address manually.'
        };
        status.textContent = (reasons[error.code] || 'Could not get location. Try again or enter the address manually.')
          + (latitude.value && longitude.value ? ' Previously captured coordinates are still retained.' : '');
      };
      try {
        window.navigator.geolocation.getCurrentPosition(position => {
          if (version !== locationVersion) return;
          const {latitude: lat, longitude: lng, accuracy} = position.coords;
          if (!Number.isFinite(lat) || !Number.isFinite(lng) || Math.abs(lat) > 90 || Math.abs(lng) > 180) { fail({code: 2}); return; }
          latitude.value = lat.toFixed(7); longitude.value = lng.toFixed(7);
          if (!location.value.trim()) location.value = `GPS: ${lat.toFixed(6)}, ${lng.toFixed(6)}`;
          locationButton.disabled = false;
          status.textContent = `Location captured${Number.isFinite(accuracy) ? ` (accuracy about ${Math.round(accuracy)} m)` : ''}. Check that this is the issue location; add a landmark if needed.`;
        }, fail, {enableHighAccuracy: true, timeout: 15000, maximumAge: 60000});
      } catch (_) { fail({code: 1}); }
    });
  });
})(window, document);
