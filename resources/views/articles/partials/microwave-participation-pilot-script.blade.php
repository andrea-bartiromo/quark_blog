<script>
(() => {
  const pilot = document.querySelector('[data-microwave-pilot]');
  if (!pilot) return;

  const questions = [...pilot.querySelectorAll('[data-pilot-question]')];
  const intro = pilot.querySelector('[data-pilot-intro]');
  const closing = pilot.querySelector('[data-pilot-closing]');
  const resume = document.getElementById('microwave-pilot-resume');
  const resumeHeading = resume?.nextElementSibling;
  const resumeTarget = resumeHeading?.matches('h2') ? resumeHeading : resume;
  const resumeNote = resume?.querySelector('[data-pilot-resume-note]');
  let startRecorded = false;
  let completionRecorded = false;

  const recordQuizEvent = (eventName) => {
    try {
      if (typeof window.gtag !== 'function') return false;

      const consent = document.cookie.match(/(?:^|;\s*)kairus_cookie_consent=([^;]+)/);
      if (!consent || JSON.parse(decodeURIComponent(consent[1]))?.analytics !== true) return false;

      window.gtag('event', eventName);
      return true;
    } catch (_) {
      return false;
    }
  };

  // Con JavaScript disponibile l'introduzione è il primo stato; senza
  // JavaScript non viene eseguita questa riga e tutte le domande restano leggibili.
  questions.forEach((question) => { question.hidden = true; });

  const goToResume = (event) => {
    event.preventDefault();
    if (!resumeTarget) return;
    if (resumeNote) resumeNote.hidden = false;
    resumeTarget.setAttribute('tabindex', '-1');
    resumeTarget.classList.add('microwave-pilot-reading-target');
    resumeTarget.focus({ preventScroll: true });
    const reducedMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches === true;
    (resume || resumeTarget).scrollIntoView({ behavior: reducedMotion ? 'auto' : 'smooth', block: 'start' });
  };

  pilot.querySelectorAll('[data-pilot-skip], [data-pilot-resume]').forEach((control) => {
    control.addEventListener('click', goToResume);
  });

  const showQuestion = (index) => {
    questions.forEach((question, questionIndex) => { question.hidden = questionIndex !== index; });
    closing.hidden = true;
    const first = questions[index]?.querySelector('input:not([disabled])');
    first?.focus();
  };

  pilot.querySelector('[data-pilot-start]')?.addEventListener('click', () => {
    intro.hidden = true;
    showQuestion(0);
    if (!startRecorded) startRecorded = recordQuizEvent('microwave_quiz_start');
  });

  questions.forEach((question, index) => {
    const confirm = question.querySelector('[data-pilot-confirm]');
    const validation = question.querySelector('[data-pilot-validation]');
    const feedback = question.querySelector('[data-pilot-feedback]');
    const result = question.querySelector('[data-pilot-result]');
    const radios = [...question.querySelectorAll('input[type="radio"]')];

    radios.forEach((radio) => radio.addEventListener('change', () => {
      confirm.disabled = false;
      validation.textContent = '';
    }));

    confirm.addEventListener('click', () => {
      const selected = radios.find((radio) => radio.checked);
      if (!selected) {
        validation.textContent = 'Scegli una risposta prima di confermare.';
        return;
      }
      const correct = selected.dataset.correct === 'true';
      radios.forEach((radio) => { radio.disabled = true; });
      confirm.hidden = true;
      result.textContent = correct ? 'La tua scelta coincide con la risposta corretta.' : 'La tua scelta non coincide con la risposta corretta.';
      feedback.hidden = false;
      feedback.focus?.();
    });

    question.querySelector('[data-pilot-next]')?.addEventListener('click', () => showQuestion(index + 1));
  });

  pilot.querySelector('[data-pilot-restart]')?.addEventListener('click', () => {
    questions.forEach((question) => {
      question.querySelectorAll('input').forEach((radio) => { radio.checked = false; radio.disabled = false; });
      question.querySelector('[data-pilot-confirm]').disabled = true;
      question.querySelector('[data-pilot-confirm]').hidden = false;
      question.querySelector('[data-pilot-feedback]').hidden = true;
      question.querySelector('[data-pilot-validation]').textContent = '';
    });
    intro.hidden = false;
    if (resumeNote) resumeNote.hidden = true;
    closing.hidden = true;
    questions.forEach((question) => { question.hidden = true; });
    pilot.querySelector('[data-pilot-start]')?.focus();
  });

  questions.at(-1)?.querySelector('[data-pilot-confirm]')?.addEventListener('click', () => {
    const feedback = questions.at(-1).querySelector('[data-pilot-feedback]');
    if (!feedback.hidden) {
      closing.hidden = false;
      closing.focus?.();
      if (startRecorded && !completionRecorded) {
        completionRecorded = recordQuizEvent('microwave_quiz_complete');
      }
    }
  });
})();
</script>
