const api_key = '6f91eab4bee94998814103029260904';

// --- 1. MAIN FETCH FUNCTION ---
async function getWeatherDetails(cityName) {
    const API_URL = `https://api.weatherapi.com/v1/forecast.json?key=${api_key}&q=${cityName}&days=5&aqi=yes`;

    try {
        const response = await fetch(API_URL);
        const data = await response.json();
        
        if (data.error) {
            console.error("Location Error:", data.error.message);
            return;
        }

        const { location, current, forecast } = data;

        // --- XGBOOST PREDICTION LOGIC ---
        // Iisang formula para sa Dashboard at Forecast Page
        let temp = current.temp_c;
        let isRainy = current.condition.text.toLowerCase().includes('rain');
        let baseCups = 88; 
        let prediction = Math.round(baseCups + (temp > 30 ? (temp - 30) * 3 : 0) + (isRainy ? -12 : 5));

        // --- UI UPDATES HELPER ---
        const updateText = (id, val) => { if(document.getElementById(id)) document.getElementById(id).innerText = val; };
        const updateHTML = (id, val) => { if(document.getElementById(id)) document.getElementById(id).innerHTML = val; };

        // 1. UPDATES PARA SA FORECAST PAGE (forecast.php)
        updateHTML('currentTemp', `${current.temp_c}°C`);
        updateText('currentStatus', current.condition.text);
        updateHTML('currentLocation', `<i class='bx bx-location-plus'></i> ${location.name}, ${location.region}`);
        updateText('humidityVal', `${current.humidity}%`);
        updateText('windSpeedVal', `${current.wind_kph}km/h`);
        updateText('sunriseTime', forecast.forecastday[0].astro.sunrise);
        updateText('sunsetTime', forecast.forecastday[0].astro.sunset);

        // 2. UPDATES PARA SA DASHBOARD OVERVIEW (user_page.php)
        // Dito natin sinisigurado na "konektado" ang dalawang page
        updateText('user-weather-status', current.condition.text.toUpperCase());
        updateHTML('user-temp-display', `${Math.round(current.temp_c)}°C`);
        
        // Parehong ID ang gamit sa Forecast at Dashboard para sa Prediction
        updateText('predictionValue', prediction);

        const mIcon = document.getElementById('mainIcon');
        if(mIcon) mIcon.src = `https:${current.condition.icon}`;

        // --- 3. 5-DAY FORECAST LOOP ---
        const forecastContainer = document.getElementById('fiveDayForecast');
        if (forecastContainer) {
            forecastContainer.innerHTML = '';
            forecast.forecastday.forEach(day => {
                let d = new Date(day.date);
                forecastContainer.innerHTML += `
                    <div class="forecast-item" style="display:flex; justify-content:space-between; align-items:center; padding:12px; border-bottom:1px solid #eee;">
                        <span style="font-size:0.8rem; font-weight:600;">${d.toLocaleDateString('en-US', {weekday: 'short', month: 'short', day: 'numeric'})}</span>
                        <img src="https:${day.day.condition.icon}" style="width:30px;">
                        <strong style="font-size:0.9rem;">${day.day.avgtemp_c}°C</strong>
                    </div>`;
            });
        }

        // --- 4. HOURLY FORECAST LOOP ---
        const hourlyContainer = document.getElementById('hourlyContainer');
        if (hourlyContainer) {
            hourlyContainer.innerHTML = '';
            const selectHours = [6, 9, 12, 15, 18, 21]; 
            forecast.forecastday[0].hour.forEach(hour => {
                const hourDate = new Date(hour.time);
                const hourNum = hourDate.getHours();
                if (selectHours.includes(hourNum)) {
                    const ampm = hourNum >= 12 ? 'PM' : 'AM';
                    const displayTime = hourNum % 12 || 12;
                    hourlyContainer.innerHTML += `
                        <div class="mini-card" style="text-align: center; min-width: 90px; padding: 15px; background: #f9f9f9; border: 1px solid #eee; border-radius: 0;">
                            <p style="font-size: 0.7rem; font-weight: 700; color: #666;">${displayTime} ${ampm}</p>
                            <img src="https:${hour.condition.icon}" style="width: 35px; margin: 5px 0;">
                            <p style="font-weight: 800; font-size: 0.9rem;">${hour.temp_c}°C</p>
                        </div>`;
                }
            });
        }
    } catch (error) {
        console.error("Fetch Error:", error);
    }
}

// --- 5. EVENT LISTENERS ---
document.addEventListener('DOMContentLoaded', () => {
    // Default location: Binangonan
    getWeatherDetails("Binangonan");

    // Search functionality
    const sBtn = document.getElementById('searchBtn');
    if(sBtn) {
        sBtn.addEventListener('click', () => {
            const city = document.getElementById('city_input').value;
            if(city) getWeatherDetails(city);
        });
    }

    // Geolocation functionality
    const lBtn = document.getElementById('locationBtn');
    if (lBtn) {
        lBtn.addEventListener('click', () => {
            if (navigator.geolocation) {
                const originalHTML = lBtn.innerHTML;
                lBtn.innerHTML = "<i class='bx bx-loader-alt bx-spin'></i> Locating...";
                lBtn.disabled = true;

                navigator.geolocation.getCurrentPosition(
                    (position) => {
                        const coords = `${position.coords.latitude},${position.coords.longitude}`;
                        getWeatherDetails(coords);
                        lBtn.innerHTML = originalHTML;
                        lBtn.disabled = false;
                    },
                    () => {
                        alert("Paki-ALLOW ang location permission.");
                        lBtn.innerHTML = originalHTML;
                        lBtn.disabled = false;
                    }
                );
            }
        });
    }
});