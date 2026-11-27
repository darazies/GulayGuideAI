<!-- Weather Report Modal -->
<div id="weatherReportModal" class="modal-overlay hidden" onclick="closeWeatherReport(event)">
    <div class="modal-content" onclick="event.stopPropagation()" style="max-width: 550px;">
        <div class="modal-header">
            <h2>🌦️ Weather Report</h2>
            <button class="modal-close" onclick="closeWeatherReport()">✕</button>
        </div>

        <div class="modal-body" style="padding: 30px 20px;">
            <!-- Current Weather Info -->
            <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 25px; border-radius: 12px; margin-bottom: 25px; box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
                    <div>
                        <div style="font-size: 14px; opacity: 0.9;">📍 Location</div>
                        <div style="font-size: 28px; font-weight: 700; margin-top: 5px;" id="weatherReportCity">Manila</div>
                    </div>
                    <div style="text-align: right;">
                        <div style="font-size: 12px; opacity: 0.9;">Temperature</div>
                        <div style="font-size: 42px; font-weight: 700; margin-top: 5px;" id="weatherReportTemp">28°C</div>
                    </div>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-top: 20px; padding-top: 20px; border-top: 1px solid rgba(255,255,255,0.2);">
                    <div>
                        <div style="font-size: 13px; opacity: 0.8;">Condition</div>
                        <div style="font-size: 16px; font-weight: 600; margin-top: 8px;" id="weatherReportCondition">Clear</div>
                    </div>
                    <div>
                        <div style="font-size: 13px; opacity: 0.8;">Humidity</div>
                        <div style="font-size: 16px; font-weight: 600; margin-top: 8px;" id="weatherReportHumidity">65%</div>
                    </div>
                </div>
            </div>

            <!-- Top Recommendation -->
            <div style="background: #f0f7f0; border-left: 4px solid #4CAF50; padding: 20px; border-radius: 8px; margin-bottom: 20px;">
                <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px;">
                    <span style="font-size: 20px;">🌱</span>
                    <strong style="color: #1a3a28; font-size: 14px;">Top Recommendation</strong>
                </div>
                <div style="color: #1a3a28; font-size: 18px; font-weight: 600; margin-top: 8px;" id="weatherReportRecommendation">Pechay (Pak Choi/Bok Choy)</div>
                <small style="display: block; margin-top: 8px; color: #4a5e46;">Perfect for current weather conditions</small>
            </div>

            <!-- Additional Details -->
            <div style="background: #fff9e6; border-left: 4px solid #ff9800; padding: 20px; border-radius: 8px;">
                <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px;">
                    <span style="font-size: 20px;">💡</span>
                    <strong style="color: #e65100; font-size: 14px;">Gardening Tip</strong>
                </div>
                <p style="color: #666; font-size: 14px; line-height: 1.6; margin: 8px 0 0;">
                    Based on today's weather, now is a great time to water your plants and check for any pest activity. Remember to water early in the morning or late afternoon to minimize evaporation.
                </p>
            </div>
        </div>

        <div class="modal-footer" style="display: flex; gap: 10px; padding: 20px;">
            <button class="btn-primary" onclick="closeWeatherReport()" style="flex: 1; margin: 0;">✓ Got It</button>
        </div>
    </div>
</div>

<style>
#weatherReportModal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.5);
    justify-content: center;
    align-items: center;
    z-index: 1000;
    backdrop-filter: blur(4px);
}

#weatherReportModal.hidden {
    display: none !important;
}

#weatherReportModal:not(.hidden) {
    display: flex;
}

.modal-overlay {
    display: flex;
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.5);
    justify-content: center;
    align-items: center;
    z-index: 1000;
    backdrop-filter: blur(4px);
}

.modal-content {
    background: white;
    border-radius: 12px;
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
    max-width: 500px;
    width: 90%;
    max-height: 90vh;
    overflow-y: auto;
    animation: slideUp 0.3s ease-out;
}

@keyframes slideUp {
    from {
        transform: translateY(50px);
        opacity: 0;
    }
    to {
        transform: translateY(0);
        opacity: 1;
    }
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px;
    border-bottom: 1px solid #e0e0e0;
}

.modal-header h2 {
    margin: 0;
    font-size: 22px;
    color: #1a3a28;
    font-weight: 700;
}

.modal-close {
    background: none;
    border: none;
    font-size: 24px;
    cursor: pointer;
    padding: 0;
    width: 32px;
    height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    transition: all 0.2s ease;
    color: #999;
}

.modal-close:hover {
    background: #f0f0f0;
    color: #333;
}

.modal-footer {
    display: flex;
    gap: 10px;
    padding: 20px;
    border-top: 1px solid #e0e0e0;
}

.btn-primary {
    background: linear-gradient(135deg, #4CAF50, #2e7d32);
    color: white;
    border: none;
    padding: 12px 24px;
    border-radius: 8px;
    font-size: 16px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(76, 175, 80, 0.3);
}

.btn-secondary {
    background: #f0f0f0;
    color: #333;
    border: none;
    padding: 12px 24px;
    border-radius: 8px;
    font-size: 16px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
}

.btn-secondary:hover {
    background: #e0e0e0;
}
</style>
