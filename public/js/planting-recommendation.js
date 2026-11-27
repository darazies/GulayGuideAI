function refreshWeatherData(event) {
    const btn = event?.target || document.querySelector('.btn-weather-action');
    const originalText = btn ? btn.textContent : 'Loading...';

    try {
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<span class="weather-loading"></span> Loading...';
        }

        const userLocation = window.PLANTING_RECOMMENDATION_CITY || 'Manila';
        return WeatherAPIClient.getRecommendations(userLocation, { forceRefresh: true })
            .then(result => {
                if (result.weather) {
                    showToast(' Weather data updated!');
                    setTimeout(() => {
                        const basePath = window.location.pathname;
                        window.location.href = `${basePath}?force_refresh=1`;
                    }, 1000);
                } else {
                    showToast('⚠️ Could not update weather data');
                }
            })
            .catch(error => {
                console.error('Error refreshing weather:', error);
                showToast('❌ Error updating weather data');
            })
            .finally(() => {
                if (btn) {
                    btn.disabled = false;
                    btn.textContent = originalText;
                }
            });
    } catch (error) {
        console.error('Error refreshing weather:', error);
        showToast('❌ Error updating weather data');
        if (btn) {
            btn.disabled = false;
            btn.textContent = originalText;
        }
    }
}

function showWeatherReport() {
    const userLocation = window.PLANTING_RECOMMENDATION_CITY || 'Manila';
    WeatherAPIClient.getWeatherReport(userLocation)
        .then(result => {
            if (result.success) {
                console.log('Weather Report:', result);
                const reportModal = document.getElementById('weatherReportModal');
                const weatherReportCity = document.getElementById('weatherReportCity');
                const weatherReportTemp = document.getElementById('weatherReportTemp');
                const weatherReportCondition = document.getElementById('weatherReportCondition');
                const weatherReportHumidity = document.getElementById('weatherReportHumidity');
                const weatherReportRecommendation = document.getElementById('weatherReportRecommendation');

                if (weatherReportCity) weatherReportCity.textContent = result.weather.city || 'Unknown';
                if (weatherReportTemp) weatherReportTemp.textContent = Math.round(result.weather.temperature || 0) + '°C';
                if (weatherReportCondition) weatherReportCondition.textContent = result.weather.condition || 'Unknown';
                if (weatherReportHumidity) weatherReportHumidity.textContent = (result.weather.humidity || 0) + '%';
                if (weatherReportRecommendation) weatherReportRecommendation.textContent = result.top_recommendations[0]?.plant_name || 'Check weather conditions';

                if (reportModal) reportModal.classList.remove('hidden');
            }
        })
        .catch(error => {
            console.error('Error fetching report:', error);
            showToast('❌ Could not load weather report');
        });
}

function closeWeatherReport(event) {
    if (event && event.target.id !== 'weatherReportModal') return;
    const modal = document.getElementById('weatherReportModal');
    if (modal) modal.classList.add('hidden');
}

function showToast(message) {
    const toast = document.getElementById('toast');
    const msg = document.getElementById('toastMsg');
    if (!toast || !msg) return;
    msg.textContent = message;
    toast.classList.add('show');
    setTimeout(() => {
        toast.classList.remove('show');
    }, 3000);
}
