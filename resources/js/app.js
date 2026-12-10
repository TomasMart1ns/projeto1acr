import './bootstrap';

document.addEventListener('submit', async (event) => {
	const form = event.target;
	if (!(form instanceof HTMLFormElement) || form.id !== 'play-form') return;
	if (form.dataset.busy === 'true') {
		event.preventDefault();
		return;
	}

	event.preventDefault();
	form.dataset.busy = 'true';

	const formData = new FormData(form);
	if (event.submitter?.name) {
		formData.set(event.submitter.name, event.submitter.value);
	}

	const buttons = document.querySelectorAll('button[form="play-form"]');
	buttons.forEach((button) => {
		button.disabled = true;
	});

	try {
		const response = await fetch(form.getAttribute('action'), {
			method: 'POST',
			body: formData,
			headers: {
				Accept: 'application/json',
				'X-Requested-With': 'XMLHttpRequest',
			},
		});

		if (!response.ok) throw new Error('Não foi possível processar a jogada.');

		const result = await response.json();
		const currentBoard = document.querySelector('.casino-layout');
		const parsedBoard = new DOMParser().parseFromString(result.board, 'text/html');
		const nextBoard = parsedBoard.querySelector('.casino-layout');
		if (!currentBoard || !nextBoard) throw new Error('Não foi possível atualizar a mesa.');
		currentBoard.replaceWith(nextBoard);

		const scoreElements = document.querySelectorAll('#score-line b');
		scoreElements.forEach((element, index) => {
			element.textContent = result.scores[index] ?? 0;
		});

		const playerScore = document.querySelector('#player-score');
		if (playerScore) playerScore.textContent = `${result.scores[0] ?? 0} pontos`;

		const gameLabel = document.querySelector('#game-label');
		if (gameLabel) gameLabel.textContent = `Jogo ${result.gameNumber} · Ronda ${result.round}`;

		const notice = document.querySelector('#game-notice');
		if (notice) {
			notice.textContent = result.message;
			notice.hidden = !result.message;
		}
	} catch (error) {
		const notice = document.querySelector('#game-notice');
		if (notice) {
			notice.textContent = error.message;
			notice.hidden = false;
		}
	} finally {
		const activeForm = document.querySelector('#play-form');
		if (activeForm) delete activeForm.dataset.busy;
		document.querySelectorAll('button[form="play-form"]').forEach((button) => {
			button.disabled = false;
		});
	}
});
