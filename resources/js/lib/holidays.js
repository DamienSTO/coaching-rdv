export async function fetchHolidays() {
    try {
        const response = await fetch('https://calendrier.api.gouv.fr/jours-feries/metropole.json');
        return await response.json();
    } catch (e) {
        return {};
    }
}
