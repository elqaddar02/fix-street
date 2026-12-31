// ========== IMAGE UPLOAD HANDLING ==========
const imageInput = document.getElementById('image');
const imageUploadArea = document.getElementById('image-upload-area');
const imagePreview = document.getElementById('image-preview');
const previewImage = document.getElementById('preview-image');

if (imageUploadArea) {
    imageUploadArea.addEventListener('click', (event) => {
        if (event.target !== imageInput) {
            imageInput.click();
        }
    });

    imageUploadArea.addEventListener('dragover', (e) => {
        e.preventDefault();
        imageUploadArea.classList.add('border-red-500', 'bg-red-50');
    });

    imageUploadArea.addEventListener('dragleave', () => {
        imageUploadArea.classList.remove('border-red-500', 'bg-red-50');
    });

    imageUploadArea.addEventListener('drop', (e) => {
        e.preventDefault();
        imageUploadArea.classList.remove('border-red-500', 'bg-red-50');
        const files = e.dataTransfer.files;
        if (files.length > 0) {
            imageInput.files = files;
            showImagePreview();
        }
    });
}

if (imageInput) {
    imageInput.addEventListener('change', showImagePreview);
}

const imageProcessingText = document.getElementById('image-processing');
let imageProcessing = false;

// Resize/compress the chosen photo in the browser, then preview the version that will be uploaded.
// GPS is read from the original file, because re-encoding the photo drops its EXIF data.
async function showImagePreview() {
    if (!imageInput.files || !imageInput.files[0]) return;

    const file = imageInput.files[0];
    const allowedTypes = ['image/jpeg', 'image/png'];

    if (!allowedTypes.includes(file.type)) {
        rejectImage(window.reportConfig.translations.imageTypes);
        return;
    }

    readExifLocation(file);

    imageProcessing = true;
    imageProcessingText?.classList.remove('hidden');

    // Shrinking the photo is an optimisation, not a requirement: the server
    // accepts the original up to UPLOAD_LIMIT. So a failure here only matters
    // when the file is genuinely too big to send — otherwise fall back to the
    // original rather than refusing a perfectly valid photo.
    const helper = window.madinupImage;
    const uploadLimit = helper?.UPLOAD_LIMIT_BYTES ?? 6 * 1024 * 1024;

    try {
        let upload = file;

        if (helper) {
            const compressed = await helper.compress(file);
            if (helper.replaceInputFile(imageInput, compressed)) {
                upload = compressed;
            }
        }

        if (upload === file && file.size > uploadLimit) {
            rejectImage(window.reportConfig.translations.imageSize);
            return;
        }

        previewImage.src = URL.createObjectURL(upload);
        imagePreview.classList.remove('hidden');
    } catch (error) {
        // The browser already accepted the type, so an error here means the
        // resize failed, not that the photo is the wrong format. Only block it
        // if sending the original would exceed the limit.
        if (file.size > uploadLimit) {
            rejectImage(window.reportConfig.translations.imageSize);
            return;
        }

        previewImage.src = URL.createObjectURL(file);
        imagePreview.classList.remove('hidden');
    } finally {
        imageProcessing = false;
        imageProcessingText?.classList.add('hidden');
    }
}

function rejectImage(message) {
    showImageAlert(message);
    imageInput.value = '';
    imagePreview.classList.add('hidden');
}

// Don't submit while the photo is still being prepared, or the original file would be sent.
imageInput?.form?.addEventListener('submit', (event) => {
    if (imageProcessing) {
        event.preventDefault();
        return;
    }
    // The server refuses a new report without a photo; say so before the round trip.
    if (window.reportConfig?.photoRequired && !(imageInput.files && imageInput.files[0])) {
        event.preventDefault();
        showImageAlert(window.reportConfig.translations.photoMissing);
        imageInput.closest('section, div')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        return;
    }

    event.preventDefault();
    sendReport(imageInput.form);
});

// Sent in the background rather than by a page load: browsers never refill a
// file input, so a reload after a refusal would make the citizen pick (or
// retake) the photo. The form simply stays as it is, photo and pin included.
let sending = false;
async function sendReport(form) {
    if (sending) return;
    sending = true;
    const button = form.querySelector('[type="submit"]');
    if (button) button.disabled = true;
    showFormErrors([]);

    let leaving = false;
    try {
        const response = await fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            headers: { 'Accept': 'application/json' },
        });

        if (response.ok) {
            const { redirect } = await response.json();
            leaving = true;
            window.location.assign(redirect);
        } else if (response.status === 422) {
            const { errors } = await response.json();
            showFormErrors(Object.values(errors).flat());
        } else if ([401, 403, 419].includes(response.status)) {
            // Signed out, expired or not allowed: trying again can't help, and
            // the server already has a page or a redirect for each of these.
            leaving = true;
            form.submit();
        } else {
            throw new Error(`Unexpected status ${response.status}`);
        }
    } catch (error) {
        console.error('Sending the report failed:', error);
        showFormErrors([window.reportConfig.translations.submitFailed], false);
    } finally {
        if (!leaving) {
            sending = false;
            if (button) button.disabled = false;
        }
    }
}

// Coming back with the browser's back button restores the page as it was left.
window.addEventListener('pageshow', (event) => {
    if (!event.persisted) return;
    sending = false;
    const button = imageInput?.form?.querySelector('[type="submit"]');
    if (button) button.disabled = false;
});

// The "please fix" heading only fits errors the citizen can fix.
function showFormErrors(messages, fixable = true) {
    const box = document.getElementById('form-errors');
    const list = document.getElementById('form-errors-list');
    if (!box || !list) return;

    list.replaceChildren(...messages.map((message) => {
        const item = document.createElement('li');
        item.textContent = message;
        return item;
    }));
    document.getElementById('form-errors-heading')?.classList.toggle('hidden', !fixable);
    box.classList.toggle('hidden', messages.length === 0);
    if (messages.length) box.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

const imageAlert = document.getElementById('image-alert');
const imageAlertText = document.getElementById('image-alert-text');
let imageAlertTimeout;

function showImageAlert(message) {
    if (!imageAlert || !imageAlertText) return;
    imageAlertText.textContent = message;
    imageAlert.classList.remove('hidden');
    clearTimeout(imageAlertTimeout);
    imageAlertTimeout = setTimeout(() => {
        imageAlert.classList.add('hidden');
    }, 4000);
}

// ========== LOCATION STATUS ==========
// Every location attempt reports back to the user. Silence was the previous
// failure mode: when a photo had no GPS tag nothing happened on screen, which
// is indistinguishable from "the feature is broken".
const statusIcon = (d) => `<svg class="mt-0.5 h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="${d}"/></svg>`;
const ICON_CHECK = statusIcon('M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z');
const ICON_PIN = statusIcon('M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z');
const ICON_CLOCK = statusIcon('M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z');
const ICON_INFO = statusIcon('m11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z');
const ICON_WARN = statusIcon('M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z');

const LOCATION_STATE = {
    photo: { icon: ICON_CHECK, tone: 'green' },
    gps: { icon: ICON_PIN, tone: 'green' },
    manual: { icon: ICON_PIN, tone: 'neutral' },
    locating: { icon: ICON_CLOCK, tone: 'neutral' },
    nophoto: { icon: ICON_INFO, tone: 'amber' },
    error: { icon: ICON_WARN, tone: 'amber' },
};

const TONE_CLASSES = {
    green: 'border-emerald-200 bg-emerald-50 text-emerald-800',
    neutral: 'border-gray-200 bg-gray-50 text-gray-700',
    amber: 'border-amber-200 bg-amber-50 text-amber-800',
};

function setLocationStatus(state, message) {
    const box = document.getElementById('location-status');
    const text = document.getElementById('location-status-text');
    if (!box || !text) return;

    const { icon, tone } = LOCATION_STATE[state] || LOCATION_STATE.manual;
    box.className = 'mt-3 rounded-lg border px-3.5 py-2.5 text-sm flex items-start gap-2.5 ' + TONE_CLASSES[tone];
    text.innerHTML = `<span class="inline-flex items-start gap-2">${icon}<span>${message}</span></span>`;
    box.classList.remove('hidden');
}

// ========== LOCATION MODE: auto-locked (from photo GPS) vs manual cascade ==========
// "auto" = a photo's EXIF GPS resolved City/District/Quartier; those fields are
// shown locked (read-only) and the map stays the only editable input, per the
// "Modifier la localisation" escape hatch back to "manual".
// "manual" is the default and the reliable fallback: the existing City ->
// District -> Quartier cascade, exactly as it worked before this feature —
// device GPS / map clicks only *suggest* values there, never lock anything.
let locationMode = 'manual';
let userEditedManualSelects = false;
let lastResolved = { city_id: null, district_id: null, quartier_id: null };

const autoPanel = document.getElementById('location-auto-panel');
const manualFieldset = document.getElementById('location-manual-fieldset');
const autoCityIdInput = document.getElementById('auto-city-id');
const autoDistrictIdInput = document.getElementById('auto-district-id');
const autoQuartierIdInput = document.getElementById('auto-quartier-id');

function enterAutoMode(resolved, cityName, districtName, quartierName) {
    locationMode = 'auto';
    lastResolved = resolved;

    updateAutoPanelValues(resolved, cityName, districtName, quartierName);

    if (autoPanel) autoPanel.classList.remove('hidden');
    if (manualFieldset) {
        manualFieldset.classList.add('hidden');
        manualFieldset.disabled = true;
    }
    [autoCityIdInput, autoDistrictIdInput, autoQuartierIdInput].forEach((el) => {
        if (el) el.disabled = false;
    });

    const areaEl = document.getElementById('location-area');
    if (areaEl) areaEl.classList.add('hidden');
}

// Updates the locked display + hidden inputs without changing mode — used when
// the citizen drags/clicks the marker while already in auto mode (the
// "Manual correction" case: GPS placed the pin, the exact spot needs a nudge,
// and that nudge can land in a different quartier/district).
function updateAutoPanelValues(resolved, cityName, districtName, quartierName) {
    lastResolved = resolved;

    const notAvailable = window.reportConfig.translations.notAvailable;
    const cityEl = document.getElementById('auto-city-name');
    const districtEl = document.getElementById('auto-district-name');
    const quartierEl = document.getElementById('auto-quartier-name');
    if (cityEl) cityEl.textContent = cityName || notAvailable;
    if (districtEl) districtEl.textContent = districtName || notAvailable;
    if (quartierEl) quartierEl.textContent = quartierName || notAvailable;

    if (autoCityIdInput) autoCityIdInput.value = resolved.city_id ?? '';
    if (autoDistrictIdInput) autoDistrictIdInput.value = resolved.district_id ?? '';
    if (autoQuartierIdInput) autoQuartierIdInput.value = resolved.quartier_id ?? '';
}

function enterManualMode() {
    locationMode = 'manual';

    if (autoPanel) autoPanel.classList.add('hidden');
    [autoCityIdInput, autoDistrictIdInput, autoQuartierIdInput].forEach((el) => {
        if (el) el.disabled = true;
    });

    if (manualFieldset) {
        manualFieldset.classList.remove('hidden');
        manualFieldset.disabled = false;
    }

    if (!userEditedManualSelects && lastResolved.city_id) {
        preFillManualSelects(lastResolved);
    }
}

const editLocationBtn = document.getElementById('edit-location-btn');
if (editLocationBtn) {
    editLocationBtn.addEventListener('click', enterManualMode);
}

// Central dispatcher: called whenever the pin moves, from whatever source
// (photo EXIF, device GPS, a map click, or a marker drag). Resolves the pin
// against the server (same resolver store() uses) and routes the result to
// wherever it belongs depending on both the source and the current mode.
let resolveRequestId = 0;

// The line under the area selects. A pin outside the covered cities means the
// report will be refused, so that one reads as a warning, not as a quiet hint.
const AREA_HINT_CLASSES = 'mt-3 text-sm text-gray-500';
const AREA_WARNING_CLASSES = 'mt-3 rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-sm font-medium text-red-700';
function showAreaLine(message, isWarning = false) {
    const areaEl = document.getElementById('location-area');
    if (!areaEl) return;
    areaEl.className = isWarning ? AREA_WARNING_CLASSES : AREA_HINT_CLASSES;
    areaEl.textContent = message;
}

function applyResolvedLocation(lat, lng, source) {
    const requestId = ++resolveRequestId;
    const areaEl = document.getElementById('location-area');

    // The pin was moved on the map or by the device: the area must follow it.
    // Cleared straight away, so a form sent before the answer arrives (or when
    // it never does) lets the server work the area out from the pin.
    // Not for 'select' (the pin followed the citizen's choice) or 'restore'.
    if (['click', 'drag', 'gps'].includes(source)) {
        clearChosenArea();
    }

    if (locationMode === 'manual') {
        showAreaLine(window.reportConfig.translations.checkingArea);
    }

    fetch(`${window.reportConfig.resolveUrl}?lat=${lat}&lng=${lng}`, {
        headers: { 'Accept': 'application/json' },
    })
        .then((res) => (res.ok ? res.json() : Promise.reject(res.status)))
        .then((data) => {
            if (requestId !== resolveRequestId) return; // a newer pin won

            if (data.outside_area) {
                if (source === 'photo') {
                    setLocationStatus('nophoto', window.reportConfig.translations.outsideArea);
                }
                showAreaLine(window.reportConfig.translations.outsideArea, true);
                return;
            }

            const resolved = {
                city_id: data.city_id,
                district_id: data.district_id,
                quartier_id: data.quartier_id,
            };

            if (source === 'photo') {
                enterAutoMode(resolved, data.city, data.district, data.quartier);
                return;
            }

            if (locationMode === 'auto') {
                // The pin moved while already locked (drag/click correction):
                // stay locked, just correct what it's locked to.
                updateAutoPanelValues(resolved, data.city, data.district, data.quartier);
                if (areaEl) areaEl.classList.add('hidden');
                return;
            }

            // The pin sits where the chosen (or already saved) area put it.
            // The lookup is by nearest known place, so near a border it can
            // name the neighbour: the choice stands, without a second opinion.
            if (['select', 'restore'].includes(source) && districtSelect?.value) {
                if (areaEl) areaEl.classList.add('hidden');
                return;
            }

            // Manual mode. The suggestion line always reflects the pin; the
            // selects follow it too, unless the citizen picked an area after
            // the pin was last moved (then the pin followed that choice).
            lastResolved = resolved;
            const parts = [data.city, data.district, data.quartier].filter(Boolean);
            if (parts.length === 0) {
                showAreaLine(window.reportConfig.translations.areaUnknown);
            } else {
                let label = parts.join(' · ');
                if (!data.district) {
                    label += ` — ${window.reportConfig.translations.cityLevelOnly}`;
                }
                showAreaLine(label);
            }
            if (!userEditedManualSelects) {
                preFillManualSelects(resolved);
            }
        })
        .catch(() => {
            if (requestId !== resolveRequestId) return;
            if (areaEl) areaEl.classList.add('hidden');
        });
}

// ========== EXIF GPS AUTO-PIN ==========
// Photos only sometimes carry GPS: WhatsApp, screenshots, downloaded images and
// captures taken with location services off all have no GPS tag. So this is one
// of three inputs, not the mechanism — and when it comes up empty we say so and
// fall through to device GPS rather than leaving the user guessing. When it IS
// present, it is authoritative: it always overwrites whatever pin is already on
// the map (device GPS from page load, an earlier manual pin), because the photo
// was taken when and where the problem actually was — the device's location
// right now, possibly reporting hours later from home, is not that.
function readExifLocation(file) {
    if (typeof EXIF === 'undefined' || !file.type.includes('jpeg')) {
        // A PNG can't carry EXIF at all, and exif-js may have failed to load.
        fallbackToDeviceLocation(window.reportConfig.translations.photoNoGpsPng);
        return;
    }

    // exif-js parses the file inside its own async reader and can throw
    // (e.g. RangeError on a truncated or oddly-structured JPEG) where we
    // cannot catch it — which would leave the callback below unreachable and
    // the user staring at an unchanged form. So the fallback is armed on a
    // timer up front, and the success path disarms it.
    let settled = false;
    const settle = (fn) => {
        if (settled) return;
        settled = true;
        clearTimeout(guard);
        fn();
    };

    const guard = setTimeout(() => {
        settle(() => fallbackToDeviceLocation(window.reportConfig.translations.photoNoGps));
    }, 2000);

    try {
        EXIF.getData(file, function () {
            let decimalLat = NaN;
            let decimalLng = NaN;

            try {
                const lat = EXIF.getTag(this, 'GPSLatitude');
                const latRef = EXIF.getTag(this, 'GPSLatitudeRef');
                const lng = EXIF.getTag(this, 'GPSLongitude');
                const lngRef = EXIF.getTag(this, 'GPSLongitudeRef');

                if (lat && lng) {
                    decimalLat = exifDmsToDecimal(lat, latRef);
                    decimalLng = exifDmsToDecimal(lng, lngRef);
                }
            } catch (e) {
                console.warn('EXIF parse failed:', e);
            }

            const validRange = !Number.isNaN(decimalLat) && !Number.isNaN(decimalLng)
                && decimalLat >= -90 && decimalLat <= 90
                && decimalLng >= -180 && decimalLng <= 180;

            if (!validRange) {
                settle(() => fallbackToDeviceLocation(window.reportConfig.translations.photoNoGps));
                return;
            }

            settle(() => {
                setLocation(decimalLat, decimalLng, 'photo');
                setLocationStatus('photo', window.reportConfig.translations.locatedFromPhoto);
            });
        });
    } catch (e) {
        console.warn('EXIF read failed:', e);
        settle(() => fallbackToDeviceLocation(window.reportConfig.translations.photoNoGps));
    }
}

// The photo had nothing usable. If we already have a pin (device GPS on load,
// or a manual click) keep it and just explain; otherwise ask the device. Either
// way this never enters auto/locked mode — only a photo with real GPS does.
function fallbackToDeviceLocation(reason) {
    const latInput = document.getElementById('latitude');
    if (latInput && latInput.value) {
        setLocationStatus('nophoto', reason + ' ' + window.reportConfig.translations.keepingCurrentPin);
        return;
    }

    setLocationStatus('nophoto', reason + ' ' + window.reportConfig.translations.tryingDevice);
    requestDeviceLocation({ silent: true });
}

function exifDmsToDecimal(dms, ref) {
    // exif-js returns each DMS component as a {numerator, denominator} rational, not a plain number.
    const toNumber = (part) => (typeof part === 'object' ? part.numerator / part.denominator : part);

    const degrees = toNumber(dms[0]);
    const minutes = toNumber(dms[1]);
    const seconds = toNumber(dms[2]);

    let decimal = degrees + minutes / 60 + seconds / 3600;
    if (ref === 'S' || ref === 'W') {
        decimal *= -1;
    }
    return decimal;
}

// ========== MAP ==========
let map;
let marker;

function initMap() {
    if (!document.getElementById('map')) return;

    const markerBase = window.reportConfig.markerBase || '/images';
    delete L.Icon.Default.prototype._getIconUrl;
    L.Icon.Default.mergeOptions({
        // Built from the app's asset URL so it also works when served from a subfolder.
        iconRetinaUrl: markerBase + '/marker-icon-2x.png',
        iconUrl: markerBase + '/marker-icon.png',
        shadowUrl: markerBase + '/marker-shadow.png',
    });

    // The covered city when there is only one, otherwise the whole of Morocco.
    const [defaultLat, defaultLng, zoom] = window.reportConfig?.defaultCenter || [31.7917, -7.0926, 6];

    map = L.map('map').setView([defaultLat, defaultLng], zoom);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors',
        maxZoom: 19
    }).addTo(map);

    map.on('click', function (e) {
        setLocation(e.latlng.lat, e.latlng.lng, 'click');
        setLocationStatus(
            'manual',
            locationMode === 'auto'
                ? window.reportConfig.translations.correctedManually
                : window.reportConfig.translations.pinnedManually
        );
    });

    const latInput = document.getElementById('latitude');
    const lngInput = document.getElementById('longitude');
    if (latInput && lngInput && latInput.value && lngInput.value) {
        // Restored after a validation error — keep whatever the user had.
        setLocation(parseFloat(latInput.value), parseFloat(lngInput.value), 'restore');
        setLocationStatus('manual', window.reportConfig.translations.pinnedManually);
    }
}

// `source` flows through to applyResolvedLocation so it can tell a photo pin
// (authoritative, enters auto mode) apart from every other kind (suggestions
// only). 'restore' (a validation-error redisplay) resolves like any manual
// pin but the mode itself is left as the template already rendered it.
function setLocation(lat, lng, source) {
    const latInput = document.getElementById('latitude');
    const lngInput = document.getElementById('longitude');

    if (latInput) latInput.value = lat.toFixed(6);
    if (lngInput) lngInput.value = lng.toFixed(6);

    if (marker) {
        map.removeLayer(marker);
    }

    marker = L.marker([lat, lng], { draggable: true }).addTo(map);
    marker.on('dragend', function () {
        const pos = marker.getLatLng();
        if (latInput) latInput.value = pos.lat.toFixed(6);
        if (lngInput) lngInput.value = pos.lng.toFixed(6);
        setLocationStatus(
            'manual',
            locationMode === 'auto'
                ? window.reportConfig.translations.correctedManually
                : window.reportConfig.translations.pinnedManually
        );
        applyResolvedLocation(pos.lat, pos.lng, 'drag');
    });

    map.setView([lat, lng], 16);

    // Picking a city/district/quartier places the pin too; say so, rather than
    // leaving an earlier "location access is blocked" message on screen.
    if (source === 'select') {
        setLocationStatus('manual', window.reportConfig.translations.placedFromArea);
    }

    applyResolvedLocation(lat, lng, source);
}

const USE_LOCATION_ICON = `<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>`;
const SPINNER_ICON = `<svg class="w-4 h-4 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>`;

// Asks the device for its position. `silent` requests (page load, or an EXIF
// miss) report failures into the status box instead of an alert() — only an
// explicit button press is worth interrupting someone over. This is always a
// suggestion (source: 'gps'), never authoritative the way photo EXIF is — see
// readExifLocation's comment on why a photo's own GPS always wins instead.
function requestDeviceLocation({ silent = false } = {}) {
    const btn = document.getElementById('use-location-btn');

    if (!navigator.geolocation) {
        setLocationStatus('error', window.reportConfig.translations.geolocationNotSupported);
        return;
    }

    if (btn) {
        btn.disabled = true;
        btn.innerHTML = SPINNER_ICON + window.reportConfig.translations.gettingLocation;
    }
    setLocationStatus('locating', window.reportConfig.translations.gettingLocation);

    const restoreButton = () => {
        if (!btn) return;
        btn.disabled = false;
        btn.innerHTML = USE_LOCATION_ICON + window.reportConfig.translations.useMyLocation;
    };

    navigator.geolocation.getCurrentPosition(
        function (position) {
            // Asked for in the background: don't move a pin placed meanwhile.
            if (silent && document.getElementById('latitude')?.value) {
                restoreButton();
                return;
            }
            setLocation(position.coords.latitude, position.coords.longitude, 'gps');
            setLocationStatus('gps', window.reportConfig.translations.locatedFromDevice);
            restoreButton();
        },
        function (error) {
            console.error('Geolocation error:', error);
            restoreButton();

            const denied = error.code === error.PERMISSION_DENIED;
            setLocationStatus(
                'error',
                denied
                    ? window.reportConfig.translations.geolocationDenied
                    : window.reportConfig.translations.geolocationError
            );

            if (!silent && !denied) {
                alert(window.reportConfig.translations.geolocationError);
            }
        },
        {
            enableHighAccuracy: true,
            timeout: 10000,
            maximumAge: 300000
        }
    );
}

const useLocationBtn = document.getElementById('use-location-btn');
if (useLocationBtn) {
    useLocationBtn.addEventListener('click', () => requestDeviceLocation({ silent: false }));
}

// ========== MANUAL CASCADE: City -> District -> Quartier ==========
// Restored as-is from the original manual flow (this is the fallback the
// citizen falls back to when no photo GPS is available, and it must keep
// working exactly like it did before this feature existed) — with one
// addition: picking anything by hand sets userEditedManualSelects, so the
// area looked up for that pin doesn't replace a deliberate choice. Moving the
// pin afterwards clears it: the saved area always matches the pin.
const citySelect = document.getElementById('city_id');
const districtSelect = document.getElementById('district_id');
const quartierSelect = document.getElementById('quartier_id');

const districtCoordinates = {};
let allDistrictOptions = [];
if (districtSelect) {
    allDistrictOptions = Array.from(districtSelect.options);
    allDistrictOptions.forEach((option) => {
        if (option.value) {
            districtCoordinates[option.value] = {
                lat: parseFloat(option.dataset.lat) || 33.5731,
                lng: parseFloat(option.dataset.lng) || -7.5898,
            };
        }
    });
}

const quartierCoordinates = {};
let allQuartierOptions = [];
if (quartierSelect) {
    allQuartierOptions = Array.from(quartierSelect.options);
    allQuartierOptions.forEach((option) => {
        if (option.value) {
            quartierCoordinates[option.value] = {
                districtId: option.dataset.districtId,
                lat: parseFloat(option.dataset.lat) || 33.5731,
                lng: parseFloat(option.dataset.lng) || -7.5898,
            };
        }
    });
}

function refreshQuartierOptions(districtId, selectedQuartierId = '') {
    if (!quartierSelect) return;
    quartierSelect.innerHTML = '';
    const emptyOption = document.createElement('option');
    emptyOption.value = '';
    emptyOption.textContent = window.reportConfig.translations.selectQuartier;
    quartierSelect.appendChild(emptyOption);

    allQuartierOptions.forEach((option) => {
        if (!option.value) return;
        if (districtId && option.dataset.districtId === districtId) {
            quartierSelect.appendChild(option.cloneNode(true));
        }
    });

    quartierSelect.value = selectedQuartierId
        && Array.from(quartierSelect.options).some((opt) => opt.value === selectedQuartierId)
        ? selectedQuartierId
        : '';
    quartierSelect.disabled = !districtId;
}

function refreshDistrictOptions(cityId, selectedDistrictId = '', selectedQuartierId = '') {
    if (!districtSelect) return;
    districtSelect.innerHTML = '';
    const emptyOption = document.createElement('option');
    emptyOption.value = '';
    emptyOption.textContent = window.reportConfig.translations.selectDistrict;
    districtSelect.appendChild(emptyOption);

    allDistrictOptions.forEach((option) => {
        if (!option.value) return;
        if (!cityId || option.dataset.cityId === cityId) {
            districtSelect.appendChild(option.cloneNode(true));
        }
    });

    districtSelect.value = selectedDistrictId
        && Array.from(districtSelect.options).some((opt) => opt.value === selectedDistrictId)
        ? selectedDistrictId
        : '';
    districtSelect.disabled = !cityId;
    refreshQuartierOptions(districtSelect.value, selectedQuartierId);
}

// Drops a district/quartier that belonged to an earlier pin position. The city
// stays: it is required, and the server refuses a pin outside it.
function clearChosenArea() {
    userEditedManualSelects = false;
    lastResolved = { city_id: null, district_id: null, quartier_id: null };
    if (autoDistrictIdInput) autoDistrictIdInput.value = '';
    if (autoQuartierIdInput) autoQuartierIdInput.value = '';
    if (citySelect) refreshDistrictOptions(citySelect.value);
}

// Suggests a city/district/quartier without overriding a deliberate pick —
// used both when entering manual mode with a prior resolution in hand, and
// whenever the pin moves in manual mode (device GPS, map click, drag).
function preFillManualSelects(resolved) {
    if (!citySelect || !resolved.city_id) return;

    citySelect.value = String(resolved.city_id);
    refreshDistrictOptions(
        String(resolved.city_id),
        resolved.district_id ? String(resolved.district_id) : '',
        resolved.quartier_id ? String(resolved.quartier_id) : ''
    );
}

if (quartierSelect) {
    quartierSelect.addEventListener('change', function () {
        userEditedManualSelects = true;
        if (this.value && quartierCoordinates[this.value]) {
            const coords = quartierCoordinates[this.value];
            setLocation(coords.lat, coords.lng, 'select');
        } else if (districtSelect.value && districtCoordinates[districtSelect.value]) {
            const coords = districtCoordinates[districtSelect.value];
            setLocation(coords.lat, coords.lng, 'select');
        }
    });
}

if (districtSelect) {
    districtSelect.addEventListener('change', function () {
        userEditedManualSelects = true;
        refreshQuartierOptions(this.value);
        if (this.value && districtCoordinates[this.value]) {
            const coords = districtCoordinates[this.value];
            setLocation(coords.lat, coords.lng, 'select');
        }
    });
}

if (citySelect) {
    citySelect.addEventListener('change', function () {
        userEditedManualSelects = true;
        if (districtSelect) districtSelect.value = '';
        if (quartierSelect) quartierSelect.value = '';
        refreshDistrictOptions(this.value);

        const selectedOption = this.options[this.selectedIndex];
        if (this.value && selectedOption.dataset.lat && selectedOption.dataset.lng) {
            setLocation(parseFloat(selectedOption.dataset.lat), parseFloat(selectedOption.dataset.lng), 'select');
        }
    });
}

// Restore cascade state after a validation-error redisplay (old() values are
// already baked into the rendered <option selected>, this just re-derives the
// enabled/disabled state and filtered option lists to match).
function initializeSelectors() {
    if (!citySelect) return;

    const initialCityId = citySelect.value;
    const initialDistrictId = districtSelect ? districtSelect.value : '';
    const initialQuartierId = quartierSelect ? quartierSelect.value : '';

    if (initialCityId) {
        refreshDistrictOptions(initialCityId, initialDistrictId, initialQuartierId);
    } else if (districtSelect) {
        districtSelect.disabled = true;
        if (quartierSelect) quartierSelect.disabled = true;
    }
}

document.addEventListener('DOMContentLoaded', () => {
    initMap();
    initializeSelectors();

    // Try the device straight away so the common case (reporting a problem
    // while standing next to it) needs no interaction at all. This only ever
    // suggests a manual-mode pin/selects — it can never lock anything, and a
    // photo with real GPS (processed afterwards, on file selection) always
    // overwrites it. Browsers only surface the permission prompt on a secure
    // origin, and a refusal just leaves the map ready for a manual pin.
    const latInput = document.getElementById('latitude');
    if (!latInput || !latInput.value) {
        requestDeviceLocation({ silent: true });
    }
});
