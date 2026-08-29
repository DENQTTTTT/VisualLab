// ============================================================
// VISUALLAB — survey.js
// Handles all respondent-side survey interactions:
//   - Study data loading from fetch-study API
//   - Answer saving (per question via save-response API)
//   - Progress tracking
//   - Final submission (demographics saved separately earlier)
// ============================================================

window.VLSurvey = (function () {

    let state = {
        token:              null,
        study:              null,
        ads:                [],
        questions:          [],
        sections:           [],
        respondentId:       null,
        sessionToken:       null,
        currentIndex:       0,
        answers:            {},
        loaded:             false,
        submitting:         false,
        randomize_ad_order: 1,
        randomize_options:  1,
    };

    const BASE_URL = window.VL?.baseUrl ?? '';

    // ── Init ───────────────────────────────────────────────
    async function init(token) {
        state.token = token;

        const saved = sessionStorage.getItem('vl_survey_' + token);
        if (saved) {
            try {
                const parsed = JSON.parse(saved);
                if (parsed.respondentId && parsed.sessionToken) {
                    state = { ...state, ...parsed };
                    state.loaded = true;
                    return { success: true, resumed: true, state };
                }
            } catch (e) { /* ignore */ }
        }

        const res  = await fetch(`${BASE_URL}/api/fetch-study.php?token=${encodeURIComponent(token)}`);
        const data = await res.json();

        if (!data.success) {
            return { success: false, message: data.message, full: data.full ?? false };
        }

        state.study              = data.study;
        state.ads                = data.ads;
        state.questions          = data.questions;
        state.sections           = data.sections;
        state.respondentId       = data.respondent_id;
        state.sessionToken       = data.session_token;
        state.randomize_ad_order = data.randomize_ad_order;
        state.randomize_options  = data.randomize_options;
        state.loaded             = true;

        _saveSession(token);

        return { success: true, resumed: false, state };
    }

    // ── Save answer ────────────────────────────────────────
    async function saveAnswer(questionId, answer) {
        state.answers[questionId] = answer;
        _saveSession(state.token);

        try {
            const res = await fetch(`${BASE_URL}/api/save-response.php`, {
                method:  'POST',
                headers: { 'Content-Type': 'application/json' },
                body:    JSON.stringify({
                    mode:          'answer',
                    respondent_id: state.respondentId,
                    session_token: state.sessionToken,
                    question_id:   questionId,
                    answer:        answer,
                }),
            });
            const data = await res.json();
            return data.success ?? false;
        } catch (e) {
            console.error('[VLSurvey] saveAnswer error:', e);
            return false;
        }
    }

    // ── Submit ─────────────────────────────────────────────
    async function submit() {
        if (state.submitting) return { success: true, message: 'Already submitting.' };
        state.submitting = true;

        try {
            const res = await fetch(`${BASE_URL}/api/save-response.php`, {
                method:  'POST',
                headers: { 'Content-Type': 'application/json' },
                body:    JSON.stringify({
                    mode:          'submit',
                    respondent_id: state.respondentId,
                    session_token: state.sessionToken,
                }),
            });
            const data = await res.json();

            if (data.success) {
                sessionStorage.removeItem('vl_survey_' + state.token);
            }

            state.submitting = false;
            return data;
        } catch (e) {
            state.submitting = false;
            console.error('[VLSurvey] submit error:', e);
            return { success: false, message: 'Network error.' };
        }
    }

    // ── Helpers ────────────────────────────────────────────
    function getQuestion(index)       { return state.questions[index] ?? null; }
    function getTotalQuestions()      { return state.questions.length; }
    function getCurrentAnswer(qId)   { return state.answers[qId] ?? null; }
    function getState()               { return state; }

    function getProgress() {
        const answered = Object.keys(state.answers).length;
        const total    = state.questions.length;
        return { answered, total, percent: total > 0 ? Math.round(answered / total * 100) : 0 };
    }

    function getQuestionsBySection(section) {
        return state.questions.filter(q => q.section === section);
    }

    function _saveSession(token) {
        try {
            sessionStorage.setItem('vl_survey_' + token, JSON.stringify({
                study:              state.study,
                ads:                state.ads,
                questions:          state.questions,
                sections:           state.sections,
                respondentId:       state.respondentId,
                sessionToken:       state.sessionToken,
                answers:            state.answers,
                currentIndex:       state.currentIndex,
                randomize_ad_order: state.randomize_ad_order,
                randomize_options:  state.randomize_options,
            }));
        } catch (e) { /* sessionStorage full */ }
    }

    return { init, saveAnswer, submit, getQuestion, getTotalQuestions,
             getCurrentAnswer, getProgress, getQuestionsBySection, getState };

})();