// ============================================================
// VISUALAB — assets/js/create-study.js
// ============================================================
(function () {
    'use strict';

    // ============================================================
    // STATE
    // ============================================================
    let currentStep        = 1;
    let studyId            = window.VL.studyId || 0;
    let publicUrl          = '';
    let qrInstance         = null;
    let activeSection      = 'perception';
    let customQuestions    = [];
    let uploadedAds        = {};
    let enabledStates      = {};
    let pendingUploadLabel = null;

    const isAlreadyPublished = !!(window.VL.study && window.VL.study.status === 'published');

    // ============================================================
    // DOM REFS
    // ============================================================
    const stepPanels = {
        1: document.getElementById('step1'),
        2: document.getElementById('step2'),
        3: document.getElementById('step3'),
        4: document.getElementById('step4'),
    };
    const stepTabs = {
        1: document.getElementById('stepTab1'),
        2: document.getElementById('stepTab2'),
        3: document.getElementById('stepTab3'),
        4: document.getElementById('stepTab4'),
    };
    const btnContinue    = document.getElementById('btnContinue');
    const btnSaveDraft   = document.getElementById('btnSaveDraft');
    const btnPublish     = document.getElementById('btnPublish');
    const uploadGrid     = document.getElementById('uploadGrid');
    const fileInput      = document.getElementById('fileInput');
    const catList        = document.getElementById('catList');
    const qListWrap      = document.getElementById('qListWrap');
    const customQModal   = document.getElementById('customQModal');
    const btnAddQ        = document.getElementById('btnAddQ');
    const btnModalCancel = document.getElementById('btnModalCancel');
    const btnModalAdd    = document.getElementById('btnModalAdd');

    // ============================================================
    // HELPERS
    // ============================================================
    function escapeHtml(str) {
        const d = document.createElement('div');
        d.textContent = str;
        return d.innerHTML;
    }
    function swalError(title, text)   { return Swal.fire({ title, text, icon:'error',   background:'#0e0e0e', color:'#fff' }); }
    function swalWarn(title, text)    { return Swal.fire({ title, text, icon:'warning', background:'#0e0e0e', color:'#fff' }); }
    function swalSuccess(title, text, timer) { return Swal.fire({ title, text, icon:'success', timer: timer||1500, showConfirmButton:false, background:'#0e0e0e', color:'#fff' }); }

    function swalLoading(title) {
        Swal.fire({
            title,
            allowOutsideClick: false,
            background: '#0e0e0e',
            color: '#fff',
            didOpen: () => Swal.showLoading()
        });
    }

    async function postJSON(url, body) {
        const res = await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify(body),
        });
        if (!res.ok) {
            const txt = await res.text();
            throw new Error('HTTP ' + res.status + ': ' + txt.substring(0, 120));
        }
        return res.json();
    }

    // ============================================================
    // STEP UNLOCK LOGIC
    // ============================================================
    function stepIsUnlocked(targetStep) {
        if (targetStep <= 1) return true;
        if (targetStep === 2) {
            const title = (document.getElementById('expTitle')?.value || '').trim();
            return title.length > 0 && studyId > 0;
        }
        if (targetStep === 3) {
            const hasA = uploadedAds['A'] || window.VL.existingAds.find(a => a.design_label === 'A');
            const hasB = uploadedAds['B'] || window.VL.existingAds.find(a => a.design_label === 'B');
            return !!(hasA && hasB);
        }
        if (targetStep === 4) return studyId > 0;
        return false;
    }

    // ============================================================
    // STEP NAVIGATION
    // ============================================================
    function showStep(step) {
        for (let i = 1; i <= 4; i++) {
            if (stepPanels[i]) stepPanels[i].classList.remove('active');
            if (stepTabs[i])   stepTabs[i].classList.remove('active', 'done');
        }
        if (stepPanels[step]) stepPanels[step].classList.add('active');
        if (stepTabs[step])   stepTabs[step].classList.add('active');
        for (let i = 1; i < step; i++) {
            if (stepTabs[i]) stepTabs[i].classList.add('done');
        }

        currentStep = step;

        if (btnContinue) btnContinue.textContent = step === 4 ? 'Publish' : 'Continue';

        if (step === 2) { renderUploadGrid(); updateWhatsNext(); }
        if (step === 3) { renderCategories(); renderQuestions(activeSection); updateAddQBtnVisibility(); }
        if (step === 4) {
            updateSummaryPanel();
            if (studyId > 0) loadPublicLinkAndQR();
            else             showQRPlaceholder();
        }
    }

    function initTabs() {
        for (let i = 1; i <= 4; i++) {
            const tab = stepTabs[i];
            if (!tab) continue;
            tab.addEventListener('click', () => {
                if (i <= currentStep) { showStep(i); return; }
                for (let s = 2; s <= i; s++) {
                    if (!stepIsUnlocked(s)) {
                        const hints = {
                            2: 'Please fill in the experiment title and save first.',
                            3: 'Please upload at least variants A and B first.',
                            4: 'Please save your questions before proceeding.',
                        };
                        swalWarn('Complete this step first', hints[s] || 'Please complete the current step.');
                        return;
                    }
                }
                showStep(i);
            });
        }
    }

    // ============================================================
    // STEP 1 — CHAR COUNTERS
    // ============================================================
    function initCharCounters() {
        [['expTitle','titleCount',100,90],['expDesc','descCount',500,450]]
            .forEach(([inputId, countId, max, warnAt]) => {
                const el  = document.getElementById(inputId);
                const cnt = document.getElementById(countId);
                if (!el || !cnt) return;
                const update = () => {
                    const len = el.value.length;
                    cnt.textContent = len + ' / ' + max;
                    cnt.classList.toggle('warn', len >= warnAt);
                };
                el.addEventListener('input', update);
                update();
            });
    }

    // ============================================================
    // STEP 1 — NUMBER SPINNER (min 1, no upper cap)
    // ============================================================
    function initNumberSpinner() {
        const minus = document.getElementById('numMinus');
        const plus  = document.getElementById('numPlus');
        const input = document.getElementById('expResponses');
        if (!minus || !plus || !input) return;
        minus.addEventListener('click', () => {
            const v = parseInt(input.value) || 1;
            if (v > 1) input.value = v - 1;
            updateSummaryPanel();
        });
        plus.addEventListener('click', () => {
            const v = parseInt(input.value) || 1;
            input.value = v + 1;
            updateSummaryPanel();
        });
        input.addEventListener('input', updateSummaryPanel);
    }

    // ============================================================
    // STEP 1 — TAG INPUT
    // ============================================================
    function initTagsInput() {
        const tagWrap  = document.getElementById('tagWrap');
        const tagInput = document.getElementById('tagInput');
        if (!tagWrap || !tagInput) return;

        let tags = [];
        try {
            const raw = window.VL.targetAudienceTags;
            if (Array.isArray(raw)) tags = raw.filter(Boolean);
        } catch(e) { tags = []; }

        function renderTags() {
            tagWrap.querySelectorAll('.tag').forEach(t => t.remove());
            tags.forEach(tag => {
                const tagEl = document.createElement('span');
                tagEl.className = 'tag';
                tagEl.appendChild(document.createTextNode(tag));
                const rm = document.createElement('button');
                rm.type = 'button'; rm.className = 'tag-remove'; rm.textContent = '✕';
                rm.addEventListener('click', (e) => { e.stopPropagation(); tags = tags.filter(t => t !== tag); renderTags(); });
                tagEl.appendChild(rm);
                tagWrap.insertBefore(tagEl, tagInput);
            });
            document.querySelectorAll('.tag-sug').forEach(s => s.classList.toggle('used', tags.includes(s.dataset.tag)));
        }

        function addTag(val) {
            const v = val.trim();
            if (v && !tags.includes(v) && tags.length < 10) { tags.push(v); renderTags(); }
        }

        tagInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ',') { e.preventDefault(); addTag(tagInput.value); tagInput.value = ''; }
            if (e.key === 'Backspace' && tagInput.value === '' && tags.length > 0) { tags.pop(); renderTags(); }
        });
        document.querySelectorAll('.tag-sug').forEach(s => s.addEventListener('click', () => addTag(s.dataset.tag)));
        window._getAudienceTags = () => tags;
        renderTags();
    }

    // ============================================================
    // STEP 1 — FORM WATCHERS
    // ============================================================
    function initFormWatchers() {
        ['expTitle','expCategory','expGoal','expResponses','expDuration','expLanguage']
            .forEach(id => { const el = document.getElementById(id); if (el) el.addEventListener('input', updateSummaryPanel); });
        updateSummaryPanel();
    }

    // ============================================================
    // SAVE DRAFT
    // ============================================================
    async function saveDraft(silent) {
        if (isAlreadyPublished && !silent) {
            await swalWarn('Already Published', 'This experiment is live and cannot be saved as a draft.');
            return false;
        }

        const titleEl = document.getElementById('expTitle');
        const title   = titleEl ? titleEl.value.trim() : '';
        if (!title) { await swalWarn('Title Required', 'Please enter an experiment title before saving.'); return false; }

        const category          = document.getElementById('expCategory')?.value  || '';
        const description       = document.getElementById('expDesc')?.value       || '';
        const goal              = document.getElementById('expGoal')?.value       || '';
        const responseTarget    = parseInt(document.getElementById('expResponses')?.value) || 300;
        const duration          = document.getElementById('expDuration')?.value   || '7 days';
        const language          = document.getElementById('expLanguage')?.value   || 'English';
        const tags              = window._getAudienceTags ? window._getAudienceTags() : [];
        const targetAudience    = JSON.stringify(tags);
        // ── Randomize toggles ────────────────────────────────────
      const togAds  = document.getElementById('togRandomizeAds');
const togOpts = document.getElementById('togRandomizeOptions');
console.log('togRandomizeAds element:', togAds);
console.log('togRandomizeAds checked:', togAds?.checked);
console.log('togRandomizeOptions element:', togOpts);
console.log('togRandomizeOptions checked:', togOpts?.checked);
const randomizeAdOrder = togAds?.checked  ? 1 : 0;
const randomizeOptions = togOpts?.checked ? 1 : 0;
console.log('randomizeAdOrder value being sent:', randomizeAdOrder);
console.log('randomizeOptions value being sent:', randomizeOptions);
        swalLoading('Saving…');
        try {
            let result;
            if (studyId === 0) {
                result = await postJSON(window.VL.baseUrl + '/api/create-study.php', {
                    title, category, description, experiment_goal: goal,
                    target_audience: targetAudience, response_target: responseTarget,
                    survey_duration: duration, language, csrf_token: window.VL.csrfToken,
                    randomize_ad_order: randomizeAdOrder,
                    randomize_options:  randomizeOptions,
                });
            } else {
                result = await postJSON(window.VL.baseUrl + '/api/update-study.php', {
                    study_id: studyId, title, category, description, experiment_goal: goal,
                    target_audience: targetAudience, response_target: responseTarget,
                    survey_duration: duration, language, csrf_token: window.VL.csrfToken,
                    randomize_ad_order: randomizeAdOrder,
                    randomize_options:  randomizeOptions,
                });
            }
            if (result.success) {
                if (studyId === 0 && result.study_id) { studyId = result.study_id; window.VL.studyId = studyId; }
                if (!silent) {
                    Swal.close();
                    await swalSuccess('Saved!', 'Your experiment has been saved as draft.');
                    window.location.href = window.VL.baseUrl + '/researcher/studies.php';
                } else {
                    Swal.close();
                }
                if (currentStep === 4 && studyId > 0) loadPublicLinkAndQR();
                updateSummaryPanel();
                return true;
            } else {
                await swalError('Error', result.message || 'Failed to save.');
                return false;
            }
        } catch (err) {
            await swalError('Network Error', err.message || 'Could not connect to server.');
            return false;
        }
    }

    // ============================================================
    // HANDLE CONTINUE
    // ============================================================
    async function handleContinue() {
        if (currentStep === 1) {
            const title = document.getElementById('expTitle')?.value || '';
            if (!title.trim()) { await swalWarn('Title Required', 'Please enter a title before continuing.'); return; }
            const saved = await saveDraft(true);
            if (saved) showStep(2);

        } else if (currentStep === 2) {
            const hasA = uploadedAds['A'] || window.VL.existingAds.find(a => a.design_label === 'A');
            const hasB = uploadedAds['B'] || window.VL.existingAds.find(a => a.design_label === 'B');
            if (!hasA || !hasB) {
                await swalWarn('Upload Required', 'Please upload at least variants A and B before continuing.');
                return;
            }
            showStep(3);

        } else if (currentStep === 3) {
            const saved = await saveQuestions();
            if (saved) showStep(4);

        } else if (currentStep === 4) {
            if (!studyId || studyId === 0) await saveDraft(true);
            await publishStudy();
        }
    }

    // ============================================================
    // SAVE QUESTIONS
    // ============================================================
    async function saveQuestions() {
        const standardQs   = getStandardQuestions();
        const allQuestions = [];

        Object.entries(standardQs).forEach(([section, questions]) => {
            questions.forEach((text, idx) => {
                const key       = section + '_' + text;
                const isEnabled = enabledStates[key] !== undefined ? enabledStates[key] : true;
                allQuestions.push({
                    section,
                    question_text: text,
                    question_type: 'variant_selection',
                    is_required:   isEnabled ? 1 : 0,
                    is_enabled:    isEnabled ? 1 : 0,
                    order_index:   idx,
                });
            });
        });

        customQuestions.forEach((cq, idx) => {
            allQuestions.push({
                section:       'custom',
                question_text: cq.text,
                question_type: 'variant_selection',
                is_required:   1,
                is_enabled:    1,
                order_index:   100 + idx,
            });
        });

        swalLoading('Saving questions…');
        try {
            const result = await postJSON(window.VL.baseUrl + '/api/save-questions.php', {
                study_id:   studyId,
                questions:  allQuestions,
                csrf_token: window.VL.csrfToken,
            });
            if (result.success) { Swal.close(); return true; }
            else { await swalError('Error', result.message || 'Failed to save questions.'); return false; }
        } catch (err) {
            await swalError('Error', 'Network error while saving questions: ' + err.message);
            return false;
        }
    }

    // ============================================================
    // PUBLISH STUDY
    // ============================================================
    async function publishStudy() {
        const conf = await Swal.fire({
            title: 'Publish Experiment?',
            text: 'Once published, your experiment will be accessible to respondents.',
            icon: 'question', showCancelButton: true,
            confirmButtonColor: '#69B900', cancelButtonColor: '#E8220A',
            confirmButtonText: 'Yes, Publish!',
            background: '#0e0e0e', color: '#fff',
        });
        if (!conf.isConfirmed) return;

        swalLoading('Publishing…');
        try {
            const data = await postJSON(window.VL.baseUrl + '/api/publish-study.php', {
                study_id: studyId, csrf_token: window.VL.csrfToken,
            });
            if (data.success) {
                Swal.close();
                await Swal.fire({ title:'Published!', text:'Your experiment is now live.', icon:'success', background:'#0e0e0e', color:'#fff' });
                window.location.href = window.VL.baseUrl + '/researcher/studies.php';
            } else {
                if (data.message && data.message.toLowerCase().includes('already published')) {
                    Swal.close();
                    await Swal.fire({ title:'Already Published', text:'This experiment is already live.', icon:'info', background:'#0e0e0e', color:'#fff' });
                    window.location.href = window.VL.baseUrl + '/researcher/studies.php';
                } else {
                    await swalError('Error', data.message || 'Failed to publish.');
                }
            }
        } catch (err) {
            await swalError('Error', 'Network error while publishing: ' + err.message);
        }
    }

    // ============================================================
    // STEP 4 — QR + PUBLIC LINK
    // ============================================================
    function showQRPlaceholder() {
        const qr = document.getElementById('qrcode');
        if (qr) qr.innerHTML = '<div style="font-size:10px;color:#444;text-align:center;padding:30px 0;">Save your study first<br>to generate QR code</div>';
        const inp = document.getElementById('pubLinkInput');
        if (inp) inp.value = 'Save your study first to generate link';
    }

    async function loadPublicLinkAndQR() {
        if (!studyId || studyId === 0) { showQRPlaceholder(); return; }
        try {
            const res  = await fetch(window.VL.baseUrl + '/api/generate-qr.php?study_id=' + studyId);
            const data = await res.json();
            if (data.success && data.url) {
                publicUrl = data.url;
                const inp = document.getElementById('pubLinkInput');
                if (inp) inp.value = publicUrl;
                const qrContainer = document.getElementById('qrcode');
                if (qrContainer) {
                    qrContainer.innerHTML = '';
                    try {
                        qrInstance = new QRCode(qrContainer, { text:publicUrl, width:120, height:120, colorDark:'#000000', colorLight:'#ffffff', correctLevel:QRCode.CorrectLevel.M });
                    } catch(e) {
                        qrContainer.innerHTML = '<div style="font-size:10px;color:#E8220A;text-align:center;">QR generation error</div>';
                    }
                }
            } else { showQRPlaceholder(); }
        } catch(e) { showQRPlaceholder(); }
    }

    function copyLinkToClipboard() {
        const inp = document.getElementById('pubLinkInput');
        if (!inp || !inp.value || inp.value.startsWith('Save')) {
            swalWarn('Not Available', 'Please save your study first to generate a shareable link.');
            return;
        }
        const url = inp.value;
        function onCopied() {
            swalSuccess('Link Copied!', 'Share this link with your respondents.');
        }
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(url).then(onCopied).catch(() => fallback());
        } else {
            fallback();
        }
        function fallback() {
            const t = document.createElement('textarea');
            t.value = url;
            t.style.cssText = 'position:fixed;top:-9999px;left:-9999px;opacity:0;';
            document.body.appendChild(t);
            t.focus(); t.select();
            try { document.execCommand('copy'); onCopied(); }
            catch(e) { swalWarn('Copy failed', 'Please copy the link manually: ' + url); }
            document.body.removeChild(t);
        }
    }

    function downloadQR() {
        const canvas = document.querySelector('#qrcode canvas');
        if (!canvas) { swalWarn('No QR Code', 'Please save your study first.'); return; }
        const a = document.createElement('a');
        a.download = 'visualab-qr.png';
        a.href     = canvas.toDataURL();
        a.click();
    }

    async function shareQRCode() {
        if (!publicUrl) { swalWarn('Not Ready', 'Please publish your study first.'); return; }
        const canvas = document.querySelector('#qrcode canvas');
        if (navigator.share && canvas) {
            try {
                canvas.toBlob(async (blob) => {
                    const file = new File([blob], 'survey-qr.png', { type:'image/png' });
                    if (navigator.canShare && navigator.canShare({ files:[file] })) {
                        await navigator.share({ title:'Visual Survey QR Code', text:'Scan to participate in our survey.', url:publicUrl, files:[file] });
                    } else {
                        await navigator.share({ title:'Visual Survey', text:'Participate!', url:publicUrl });
                    }
                }, 'image/png');
            } catch(err) { if (err.name !== 'AbortError') copyLinkToClipboard(); }
        } else if (navigator.share) {
            try { await navigator.share({ title:'Visual Survey', text:'Participate!', url:publicUrl }); }
            catch(err) { if (err.name !== 'AbortError') copyLinkToClipboard(); }
        } else { copyLinkToClipboard(); }
    }

    function initStep4Events() {
        document.getElementById('btnCopyLink')  ?.addEventListener('click', copyLinkToClipboard);
        document.getElementById('btnDownloadQR')?.addEventListener('click', downloadQR);
        document.getElementById('btnShareQR')   ?.addEventListener('click', shareQRCode);
    }

    // ============================================================
    // STEP 2 — UPLOAD GRID
    // ============================================================
    function renderUploadGrid() {
        if (!uploadGrid) return;
        window.VL.existingAds.forEach(ad => {
            uploadedAds[ad.design_label] = { id: ad.id, path: ad.image_path, filename: ad.image_path.split('/').pop(), size: 0 };
        });

        uploadGrid.innerHTML = '';
        ['A','B','C','D'].forEach(label => {
            const existing = uploadedAds[label];
            const slot = document.createElement('div');
            slot.className = 'upload-slot' + (existing ? ' has-file' : '');
            slot.dataset.label = label;

            if (!existing) {
                slot.addEventListener('click', () => triggerUpload(label));
                slot.addEventListener('dragover', e => { e.preventDefault(); slot.classList.add('drag-over'); });
                slot.addEventListener('dragleave', () => slot.classList.remove('drag-over'));
                slot.addEventListener('drop', e => { e.preventDefault(); slot.classList.remove('drag-over'); const f = e.dataTransfer.files[0]; if (f) handleFileUpload(label, f); });
            }

            const badge = document.createElement('div');
            badge.className = 'upload-slot-label';
            badge.textContent = label;
            slot.appendChild(badge);

            if (existing) {
                const img = document.createElement('img');
                img.src = window.VL.baseUrl + '/' + existing.path;
                img.className = 'upload-preview-img';
                slot.appendChild(img);

                const info = document.createElement('div');
                info.className = 'upload-file-info';
                info.innerHTML = '<div class="upload-file-name">'+escapeHtml(existing.filename.substring(0,24))+'</div>'
                    +'<div class="upload-file-size">'+(existing.size?(existing.size/1024).toFixed(1)+' KB':'Uploaded')+'</div>';
                slot.appendChild(info);

                const actions = document.createElement('div');
                actions.className = 'upload-actions';
                actions.innerHTML = '<button class="upload-action-btn preview">Preview</button>'
                    +'<button class="upload-action-btn replace">Replace</button>'
                    +'<button class="upload-action-btn delete">Delete</button>';
                slot.appendChild(actions);

                actions.querySelector('.preview').addEventListener('click', e => { e.stopPropagation(); window.open(window.VL.baseUrl+'/'+existing.path,'_blank'); });
                actions.querySelector('.replace').addEventListener('click', e => { e.stopPropagation(); triggerUpload(label); });
                actions.querySelector('.delete') .addEventListener('click', e => { e.stopPropagation(); deleteAd(existing.id, label); });
            } else {
                const ph = document.createElement('div');
                ph.className = 'upload-placeholder';
                ph.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>'
                    +'<p>Click or drag image</p><span>JPG, PNG, WEBP up to 2MB</span>';
                slot.appendChild(ph);
            }
            uploadGrid.appendChild(slot);
        });

        updateWhatsNext();
        updateSummaryPanel();
    }

    function triggerUpload(label) { pendingUploadLabel = label; fileInput.click(); }

    async function handleFileUpload(label, file) {
        if (!file.type.startsWith('image/')) { await swalError('Invalid file', 'Please upload a JPG, PNG, or WEBP image.'); return; }
        if (file.size > 2*1024*1024)         { await swalError('File too large', 'Maximum file size is 2MB.'); return; }

        if (studyId === 0) {
            swalLoading('Saving draft first…');
            const saved = await saveDraft(true);
            if (!saved) { Swal.close(); return; }
        }

        const formData = new FormData();
        formData.append('study_id',   studyId);
        formData.append('label',      label);
        formData.append('csrf_token', window.VL.csrfToken);
        formData.append('image',      file);

        swalLoading('Uploading…');
        try {
            const res    = await fetch(window.VL.baseUrl + '/api/upload-ad.php', { method:'POST', body:formData });
            const result = await res.json();
            if (result.success) {
                uploadedAds[label] = { id:result.ad_id, path:result.image_path, filename:result.filename||result.image_path.split('/').pop(), size:result.size||0 };
                const existingIdx = window.VL.existingAds.findIndex(a => a.design_label === label);
                if (existingIdx >= 0) {
                    window.VL.existingAds[existingIdx].id         = result.ad_id;
                    window.VL.existingAds[existingIdx].image_path = result.image_path;
                } else {
                    window.VL.existingAds.push({ id:result.ad_id, design_label:label, image_path:result.image_path });
                }
                renderUploadGrid();
                Swal.close();
                await swalSuccess('Uploaded!', '', 1200);
                updateSummaryPanel();
            } else {
                await swalError('Upload failed', result.message || 'Unknown error.');
            }
        } catch(err) {
            await swalError('Error', 'Network error while uploading: ' + err.message);
        }
    }

    async function deleteAd(adId, label) {
        const conf = await Swal.fire({ title:'Delete this visual?', text:'This cannot be undone.', icon:'warning', showCancelButton:true, confirmButtonColor:'#E8220A', cancelButtonColor:'#1a1a1a', confirmButtonText:'Delete', background:'#0e0e0e', color:'#fff' });
        if (!conf.isConfirmed) return;
        try {
            const data = await postJSON(window.VL.baseUrl + '/api/delete-ad.php', { ad_id:adId, csrf_token:window.VL.csrfToken });
            if (data.success) {
                delete uploadedAds[label];
                window.VL.existingAds = window.VL.existingAds.filter(a => a.design_label !== label);
                renderUploadGrid();
                await swalSuccess('Deleted', '', 1200);
                updateSummaryPanel();
            } else { await swalError('Error', data.message || 'Failed to delete.'); }
        } catch(err) { await swalError('Error', 'Network error.'); }
    }

    function updateWhatsNext() {
        const hasA = uploadedAds['A'] || window.VL.existingAds.find(a => a.design_label === 'A');
        const hasB = uploadedAds['B'] || window.VL.existingAds.find(a => a.design_label === 'B');
        const done = hasA && hasB;
        const dot  = document.getElementById('wn1dot');
        const item = document.getElementById('wn1');
        if (dot)  { dot.className = done ? 'wn-dot done' : 'wn-dot active'; dot.textContent = done ? '✓' : '1'; }
        if (item)   item.classList.toggle('current', done);
    }

    function initFileInput() {
        if (fileInput) {
            fileInput.addEventListener('change', e => {
                if (pendingUploadLabel && e.target.files[0]) {
                    handleFileUpload(pendingUploadLabel, e.target.files[0]);
                    fileInput.value = '';
                    pendingUploadLabel = null;
                }
            });
        }
    }

    // ============================================================
    // STEP 3 — STANDARD QUESTIONS
    // ============================================================
    function getStandardQuestions() {
        const lang = document.getElementById('expLanguage')?.value;
        if (lang === 'Filipino') {
            return {
                perception: [
                    "Alin sa mga advertisement ang mas kaakit-akit sa mata?",
                    "Alin sa mga disenyo ang mas nakakaakit ng iyong pansin?",
                    "Alin sa mga advertisement ang may mas magandang layout composition?",
                    "Alin sa mga disenyo ang may mas malinaw na visual hierarchy?",
                    "Alin sa mga advertisement ang mas maganda sa paningin?",
                    "Alin sa mga disenyo ang mas epektibong gumagamit ng mga kulay?",
                    "Alin sa mga advertisement ang may mas madaling basahing typography?",
                    "Alin sa mga disenyo ang mas moderno at kaakit-akit?",
                    "Alin sa mga advertisement ang mas epektibong nagpapakita ng produkto/serbisyo?",
                    "Alin sa mga advertisement ang nag-iiwan ng mas malakas na unang impresyon?",
                ],
                cognitive: [
                    "Alin sa mga advertisement ang mas malinaw na nagpaparating ng mensahe?",
                    "Alin sa mga disenyo ang mas madaling maunawaan?",
                    "Alin sa mga advertisement ang mas mukhang propesyonal?",
                    "Alin sa mga disenyo ang mas kapani-paniwala?",
                    "Alin sa mga advertisement ang nagbibigay ng mas malinaw na impormasyon tungkol sa produkto?",
                    "Alin sa mga disenyo ang mas organisado ang hitsura?",
                    "Alin sa mga advertisement ang mas nagpapaalala ng produkto/serbisyo?",
                    "Alin sa mga disenyo ang mas kumakatawan sa brand?",
                    "Alin sa mga advertisement ang mas kapani-paniwala?",
                    "Alin sa mga advertisement ang mas nakatutulong sa pag-unawa ng layunin nito?",
                ],
                emotional: [
                    "Alin sa mga advertisement ang mas nakaka-apekto sa damdamin?",
                    "Alin sa mga disenyo ang mas nakakagawa ng interes?",
                    "Alin sa mga advertisement ang mas masaya at kasiya-siyang panoorin?",
                    "Alin sa mga disenyo ang may mas malakas na emosyonal na epekto?",
                    "Alin sa mga advertisement ang mas nakaka-relate?",
                    "Alin sa mga disenyo ang nagbibigay ng mas positibong impresyon?",
                    "Alin sa mga advertisement ang mas nakaka-engganyo?",
                    "Alin sa mga disenyo ang mas nararamdamang koneksyon mo emosyonal?",
                    "Alin sa mga advertisement ang mas malikhain?",
                    "Alin sa mga disenyo ang may mas malakas na pangkalahatang emosyonal na apela?",
                ],
                behavioral: [
                    "Alin sa mga advertisement ang mas malamang na iki-click mo?",
                    "Alin sa mga disenyo ang mas malamang na mag-udyok sa iyo na bumili?",
                    "Alin sa mga advertisement ang mas malamang na makipag-ugnayan ka sa brand?",
                    "Alin sa mga disenyo ang mas nakaka-impluwensya?",
                    "Alin sa mga advertisement ang mas nagpapahiwatig sa iyo na alamin ang higit pa?",
                    "Alin sa mga disenyo ang mas malamang na ibahagi mo?",
                    "Alin sa mga advertisement ang mas nagpapataas ng iyong interes sa produkto/serbisyo?",
                    "Alin sa mga disenyo ang mas nakaka-impluwensya sa iyong desisyon sa pagbili?",
                    "Alin sa mga advertisement ang mas malamang na subukan mo ang produkto/serbisyo?",
                    "Alin sa mga disenyo ang pinaka-malamang na makakaapekto sa iyong intensyon sa pagbili?",
                ],
            };
        }
        // English (default)
        return {
            perception: [
                "Which advertisement is more visually attractive?",
                "Which design catches your attention more?",
                "Which advertisement has a better layout composition?",
                "Which design has better visual hierarchy?",
                "Which advertisement appears more aesthetically pleasing?",
                "Which design uses colors more effectively?",
                "Which advertisement has more readable typography?",
                "Which design looks more modern and appealing?",
                "Which advertisement presents the product/service more effectively?",
                "Which advertisement leaves a stronger first impression?",
            ],
            cognitive: [
                "Which advertisement communicates the message more clearly?",
                "Which design is easier to understand?",
                "Which advertisement looks more professional?",
                "Which design feels more trustworthy?",
                "Which advertisement gives clearer product information?",
                "Which design appears more organized?",
                "Which advertisement makes the product/service easier to remember?",
                "Which design better represents the brand?",
                "Which advertisement appears more credible?",
                "Which advertisement helps you understand the purpose better?",
            ],
            emotional: [
                "Which advertisement feels more emotionally appealing?",
                "Which design creates more interest?",
                "Which advertisement feels more enjoyable to view?",
                "Which design gives a stronger emotional impact?",
                "Which advertisement feels more relatable?",
                "Which design creates a more positive impression?",
                "Which advertisement feels more engaging?",
                "Which design do you emotionally connect with more?",
                "Which advertisement feels more creative?",
                "Which design gives a stronger overall emotional appeal?",
            ],
            behavioral: [
                "Which advertisement would make you more likely to click?",
                "Which design would encourage you to purchase?",
                "Which advertisement would make you engage with the brand?",
                "Which design feels more persuasive?",
                "Which advertisement would make you want to learn more?",
                "Which design would make you share the advertisement?",
                "Which advertisement increases your interest in the product/service?",
                "Which design would influence your buying decision more?",
                "Which advertisement would make you consider trying the product/service?",
                "Which design would most likely affect your purchasing intention?",
            ],
        };
    }

    function loadEnabledStates() {
        if (!window.VL.existingQuestions || !window.VL.existingQuestions.length) return;
        window.VL.existingQuestions.forEach(q => {
            if (q.section === 'custom') {
                customQuestions.push({ section: 'custom', text: q.question_text, type: q.question_type || 'variant_selection' });
                return;
            }
            const key = q.section + '_' + q.question_text;
            enabledStates[key] = !!q.is_enabled;
        });
    }

    function getEnabledCount(section) {
        if (section === 'custom') return customQuestions.length;
        const qs = getStandardQuestions()[section];
        if (!qs) return 0;
        let count = 0;
        qs.forEach(text => {
            const key     = section + '_' + text;
            const enabled = enabledStates[key] !== undefined ? enabledStates[key] : true;
            if (enabled) count++;
        });
        return count;
    }

    function refreshCatCounts() {
        document.querySelectorAll('.cat-card[data-section]').forEach(card => {
            const sec   = card.dataset.section;
            const badge = card.querySelector('.cat-count');
            if (badge) badge.textContent = getEnabledCount(sec);
        });
    }

    // ============================================================
    // STEP 3 — RENDER CATEGORIES (Custom as 5th)
    // ============================================================
    function renderCategories() {
        if (!catList) return;
        const cats = [
            { id:'perception', name:'Perception', desc:'Visual appeal and aesthetics',      icon:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M22 12c0 5.52-4.48 10-10 10S2 17.52 2 12 6.48 2 12 2s10 4.48 10 10z"/></svg>' },
            { id:'cognitive',  name:'Cognitive',  desc:'Message clarity and understanding', icon:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2a10 10 0 0110 10c0 2.5-1 5-2.5 7-1.5 2-3 2.5-5 3-2 .5-3 .5-4 .5s-2 0-4-.5c-2-.5-3.5-1-5-3C3 17 2 14.5 2 12 2 6.48 6.48 2 12 2z"/><path d="M12 8v4l2 2"/></svg>' },
            { id:'emotional',  name:'Emotional',  desc:'Emotional connection and impact',   icon:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M8 14s1.5 2 4 2 4-2 4-2"/><line x1="9" y1="9" x2="9.01" y2="9"/><line x1="15" y1="9" x2="15.01" y2="9"/></svg>' },
            { id:'behavioral', name:'Behavioral', desc:'Action and purchase intent',        icon:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 01-3.46 0"/></svg>' },
            { id:'custom',     name:'Custom',     desc:'Your own custom questions (max 3)', icon:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>' },
        ];
        catList.innerHTML = '';
        cats.forEach(cat => {
            const count = getEnabledCount(cat.id);
            const card  = document.createElement('div');
            card.className       = 'cat-card' + (activeSection === cat.id ? ' active' : '');
            card.dataset.section = cat.id;
            card.innerHTML = '<div class="cat-card-head"><div class="cat-card-name">'+cat.icon+'<span>'+cat.name+'</span></div><div class="cat-count">'+count+'</div></div><div class="cat-card-sub">'+cat.desc+'</div>';
            card.addEventListener('click', () => {
                document.querySelectorAll('.cat-card').forEach(c => c.classList.remove('active'));
                card.classList.add('active');
                activeSection = cat.id;
                renderQuestions(cat.id);
                updateAddQBtnVisibility();
            });
            catList.appendChild(card);
        });
        updateAddQBtnVisibility();
    }

    // ============================================================
    // STEP 3 — ADD BUTTON VISIBILITY
    // ============================================================
    function updateAddQBtnVisibility() {
        if (!btnAddQ) return;
        if (activeSection === 'custom') {
            btnAddQ.style.display = customQuestions.length >= 3 ? 'none' : 'flex';
        } else {
            btnAddQ.style.display = 'none';
        }
    }

    // ============================================================
    // STEP 3 — RENDER QUESTIONS
    // ============================================================
    function renderQuestions(section) {
        if (!qListWrap) return;
        qListWrap.innerHTML = '';

        if (section === 'custom') {
            if (customQuestions.length === 0) {
                const empty = document.createElement('div');
                empty.style.cssText = 'padding:24px 16px;text-align:center;font-size:12px;color:#555;line-height:1.7;';
                empty.innerHTML = '<div style="font-size:22px;margin-bottom:8px;">✏️</div>'
                    + 'No custom questions yet.<br>'
                    + '<span style="color:#444;font-size:11px;">Click "+ Add Custom Question" below to add one (max 3).</span>';
                qListWrap.appendChild(empty);
            } else {
                customQuestions.forEach((cq, idx) => {
                    const item = document.createElement('div');
                    item.className = 'q-item';
                    item.innerHTML = '<div class="q-num">'+(idx+1)+'</div>'
                        +'<div class="q-body"><div class="q-text">'+escapeHtml(cq.text)+'</div>'
                        +'<div class="q-type-chips"><span class="q-chip variant">Variant Selection (A/B/C/D)</span></div></div>'
                        +'<div class="q-toggle">'
                        +'<button style="background:rgba(232,34,10,.12);border:1px solid rgba(232,34,10,.2);color:#E8220A;border-radius:5px;padding:3px 8px;font-size:10px;font-weight:600;cursor:pointer;font-family:inherit;" data-idx="'+idx+'">Remove</button>'
                        +'</div>';
                    item.querySelector('button[data-idx]').addEventListener('click', e => {
                        const i = parseInt(e.target.dataset.idx);
                        customQuestions.splice(i, 1);
                        renderQuestions('custom');
                        refreshCatCounts();
                        updateAddQBtnVisibility();
                    });
                    qListWrap.appendChild(item);
                });
            }
            updateAddQBtnVisibility();
            return;
        }

        // Standard sections
        const qs = getStandardQuestions()[section];
        if (!qs) return;

        qs.forEach((text, idx) => {
            const key     = section + '_' + text;
            const enabled = enabledStates[key] !== undefined ? enabledStates[key] : true;
            const item    = document.createElement('div');
            item.className = 'q-item' + (enabled ? '' : ' disabled');
            item.innerHTML = '<div class="q-num">'+(idx+1)+'</div>'
                +'<div class="q-body"><div class="q-text">'+escapeHtml(text)+'</div>'
                +'<div class="q-type-chips"><span class="q-chip variant">Variant Selection (A/B/C/D)</span></div></div>'
                +'<div class="q-toggle"><label class="toggle-switch"><input type="checkbox" data-section="'+section+'" data-text="'+escapeHtml(text)+'" '+(enabled?'checked':'')+'><span class="toggle-slider"></span></label></div>';

            item.querySelector('input[type=checkbox]').addEventListener('change', e => {
                const k = e.target.dataset.section + '_' + e.target.dataset.text;
                enabledStates[k] = e.target.checked;
                item.classList.toggle('disabled', !e.target.checked);
                refreshCatCounts();
            });
            qListWrap.appendChild(item);
        });
    }

    // ============================================================
    // CUSTOM QUESTION MODAL
    // ============================================================
    let pendingCustomSection = 'custom';

    function initCustomModal() {
        if (btnAddQ) {
            btnAddQ.addEventListener('click', () => {
                pendingCustomSection = 'custom';
                document.getElementById('customQText').value = '';
                customQModal.classList.add('open');
            });
        }
        if (btnModalCancel) btnModalCancel.addEventListener('click', () => customQModal.classList.remove('open'));
        if (btnModalAdd)    btnModalAdd.addEventListener('click', addCustomQuestion);
        customQModal.addEventListener('click', e => { if (e.target === customQModal) customQModal.classList.remove('open'); });
    }

    function addCustomQuestion() {
        const text = document.getElementById('customQText').value.trim();
        if (!text) { swalError('Error', 'Please enter a question.'); return; }

        if (customQuestions.length >= 3) {
            swalWarn('Limit Reached', 'Maximum 3 custom questions allowed.'); return;
        }

        customQuestions.push({ section: 'custom', text, type: 'variant_selection' });
        customQModal.classList.remove('open');
        renderQuestions('custom');
        refreshCatCounts();
        updateAddQBtnVisibility();
    }

    // ============================================================
    // STEP 4 — SUMMARY PANEL
    // ============================================================
    function updateSummaryPanel() {
        const thumbs = document.getElementById('summaryThumbs');
        if (thumbs) {
            thumbs.innerHTML = '';
            ['A','B','C','D'].forEach(lbl => {
                const ad = uploadedAds[lbl] || window.VL.existingAds.find(a => a.design_label === lbl);
                if (!ad) return;
                const mini = document.createElement('div');
                mini.className = 'ad-thumb-mini';
                mini.innerHTML = '<div class="ad-lbl">'+lbl+'</div><img src="'+window.VL.baseUrl+'/'+(ad.path||ad.image_path)+'" alt="">';
                thumbs.appendChild(mini);
            });
            if (!thumbs.children.length) thumbs.innerHTML = '<span style="font-size:10px;color:#444;">No visuals uploaded yet</span>';
        }

        const rows = document.getElementById('summaryRows');
        if (rows) {
            const title    = document.getElementById('expTitle')    ?.value || 'Untitled';
            const category = document.getElementById('expCategory') ?.value || '—';
            const goal     = document.getElementById('expGoal')     ?.value || '—';
            const resp     = document.getElementById('expResponses')?.value || '300';
            const dur      = document.getElementById('expDuration') ?.value || '—';
            const lang     = document.getElementById('expLanguage') ?.value || '—';
            rows.innerHTML = [
                ['Experiment Title',title],['Category',category],['Goal',goal],
                ['Target Responses',resp], ['Duration',dur],     ['Language',lang],
            ].map(([k,v]) => '<div class="summary-row"><span class="summary-key">'+k+'</span><span class="summary-val">'+escapeHtml(v)+'</span></div>').join('');
        }

        const reach = document.getElementById('reachVal');
        if (reach) reach.textContent = document.getElementById('expResponses')?.value || '300';
    }

    // ============================================================
    // POPULATE EDIT MODE
    // ============================================================
function populateEditMode() {
    if (studyId > 0) {
        window.VL.existingAds.forEach(ad => {
            uploadedAds[ad.design_label] = { id:ad.id, path:ad.image_path, filename:ad.image_path.split('/').pop(), size:0 };
        });
        loadEnabledStates();
        updateSummaryPanel();

        // ── Restore toggle values from window.VL ──
        const togAds  = document.getElementById('togRandomizeAds');
        const togOpts = document.getElementById('togRandomizeOptions');
        if (togAds)  togAds.checked  = !!window.VL.randomizeAdOrder;
        if (togOpts) togOpts.checked = !!window.VL.randomizeOptions;
    }
}

    // ============================================================
    // LOCK SAVE DRAFT WHEN PUBLISHED
    // ============================================================
    function applyPublishedLock() {
        if (!isAlreadyPublished) return;
        if (btnSaveDraft) {
            btnSaveDraft.disabled = true;
            btnSaveDraft.title    = 'This experiment is already published';
            btnSaveDraft.style.opacity = '0.3';
            btnSaveDraft.style.cursor  = 'not-allowed';
        }
    }

    // ============================================================
    // LOGOUT
    // ============================================================
    function initLogout() {
        document.querySelector('#vlLogoutBtn')?.addEventListener('click', function(e) {
            e.preventDefault();
            const href = this.href;
            Swal.fire({
                title:'Log out?', text:'You will be returned to the login page.',
                icon:'warning', showCancelButton:true,
                confirmButtonColor:'#E8220A', cancelButtonColor:'#1a1a1a',
                confirmButtonText:'Yes, log out', cancelButtonText:'Cancel',
                background:'#0e0e0e', color:'#fff',
            }).then(r => { if (r.isConfirmed) window.location.href = href; });
        });
    }

    // ============================================================
    // INIT
    // ============================================================
    function init() {
        initCharCounters();
        initNumberSpinner();
        initTagsInput();
        initFormWatchers();
        initTabs();
        initFileInput();
        initStep4Events();
        initCustomModal();
        initLogout();
        populateEditMode();

        renderCategories();
        renderQuestions(activeSection);
        updateAddQBtnVisibility();

        if (btnContinue)  btnContinue.addEventListener('click', handleContinue);
        if (btnSaveDraft) btnSaveDraft.addEventListener('click', () => saveDraft(false));
        if (btnPublish)   btnPublish.addEventListener('click',   () => publishStudy());

        applyPublishedLock();

        const startStep = window.VL.startStep || 1;
        showStep(startStep);

        if (startStep === 4 && studyId > 0) loadPublicLinkAndQR();
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();

})();