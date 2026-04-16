const apiKey = 'd6b1ef14ffdf3e0b7c444e97da082fe2';
const searchBtn = document.getElementById('searchBtn');
const cityInput = document.getElementById('city_input');

async function getWeatherData(city) {
    if (!city) return;
    
    try {
        // 1. Hanapin ang Latitude at Longitude ng City
        const geoUrl = `https://api.openweathermap.org/geo/1.0/direct?q=${city}&limit=1&appid=${apiKey}`;
        const geoResponse = await fetch(geoUrl);
        const geoData = await geoResponse.json();

        if (geoData.length === 0) {
            alert("Hindi mahanap ang city!");
            return;
        }

        const { lat, lon, name } = geoData[0];

        // 2. Kunin ang Weather Data
        const weatherUrl = `https://api.openweathermap.org/data/2.5/weather?lat=${lat}&lon=${lon}&units=metric&appid=${apiKey}`;
        const weatherResponse = await fetch(weatherUrl);
        const data = await weatherResponse.json();

        // 3. I-update ang HTML (Ito ang magpapakita ng data sa screen)
        document.querySelector('.details h2').innerHTML = `${Math.round(data.main.temp)}°C`;
        document.querySelector('.details p:last-child').innerText = data.weather[0].description;
        document.getElementById('humidityVal').innerText = `${data.main.humidity}%`;
        document.getElementById('pressureVal').innerText = `${data.main.pressure} hPa`;
        document.getElementById('visibilityVal').innerText = `${data.visibility / 1000} km`;
        document.getElementById('windSpeedVal').innerText = `${data.wind.speed} m/s`;
        document.getElementById('feelsVal').innerHTML = `${Math.round(data.main.feels_like)}°C`;
        document.querySelector('.card-footer p:last-child').innerHTML = `<i class="fa-light fa-location-dot"></i> ${name}`;

    } catch (error) {
        console.log("May error:", error);
        alert("Nagka-problema sa pag-fetch ng data.");
    }
}

// Click listener para sa button
searchBtn.addEventListener('click', () => {
    getWeatherData(cityInput.value);
});

// Enter key listener
cityInput.addEventListener('keypress', (e) => {
    if (e.key === 'Enter') getWeatherData(cityInput.value);
});