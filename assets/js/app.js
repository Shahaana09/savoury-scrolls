const results = document.getElementById('results');

function escapeHtml(text) {
  const div = document.createElement('div');
  div.textContent = text;
  return div.innerHTML;
}

document.getElementById('searchBtn').addEventListener('click', async () => {
  const params = new URLSearchParams({
    ingredients: document.getElementById('ingredients').value,
    cuisine: document.getElementById('cuisine').value,
    diet: document.getElementById('diet').value,
    maxReadyTime: document.getElementById('time').value
  });

  results.textContent = 'Searching...';

  try {
    const res = await fetch('api/search.php?' + params);
    const data = await res.json();

    if (data.error || !data.results) {
      results.textContent = data.error || data.message || 'Something went wrong.';
      return;
    }
    if (data.results.length === 0) {
      results.textContent = 'No recipes found. Try different ingredients.';
      return;
    }

    results.innerHTML = data.results.map(r => {
      const cal = r.nutrition && r.nutrition.nutrients
        ? r.nutrition.nutrients.find(n => n.name === 'Calories')
        : null;
      return `
        <a class="card" href="recipe.php?id=${r.id}">
          <img src="${escapeHtml(r.image)}" alt="${escapeHtml(r.title)}">
          <h3>${escapeHtml(r.title)}</h3>
          <p>${cal ? Math.round(cal.amount) + ' kcal' : ''}</p>
        </a>`;
    }).join('');
  } catch (e) {
    results.textContent = 'Network error. Please try again.';
  }
});