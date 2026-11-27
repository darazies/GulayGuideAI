<!-- Plant Date Picker Modal -->
<div id="plantDatePickerModal" class="modal-overlay hidden" onclick="closePlantDatePicker(event)">
    <div class="modal-content" onclick="event.stopPropagation()" style="max-width: 450px;">
        <div class="modal-header">
            <h2>📅 When was <span id="datePickerPlantName"></span> planted?</h2>
            <button class="modal-close" onclick="closePlantDatePicker()">✕</button>
        </div>

        <div class="modal-body" style="padding: 30px 20px;">
            <p style="color: #666; margin-bottom: 20px; text-align: center;">
                Enter the planting date so we can create a personalized care schedule.
            </p>

            <div style="margin-bottom: 25px;">
                <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #333;">
                    📌 Planting Date
                </label>
                <input 
                    type="date" 
                    id="plantedDateInput" 
                    required
                    min="{{ now()->format('Y-m-d') }}"
                    style="
                        width: 100%;
                        padding: 12px 15px;
                        border: 2px solid #e0e0e0;
                        border-radius: 8px;
                        font-size: 16px;
                        font-family: inherit;
                        transition: all 0.3s ease;
                    "
                    onchange="validateDateInput()"
                    oninput="validateDateInput()"
                    onfocus="this.style.borderColor='#4CAF50'"
                    onblur="this.style.borderColor='#e0e0e0'"
                />
                <small style="display: block; margin-top: 6px; color: #999;">
                    Select today if you just planted it, or choose a future planting date.
                </small>
            </div>

            <div style="background: #f5f5f5; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 8px;">
                    <span style="font-size: 18px;">💡</span>
                    <strong style="color: #333;">Quick Tips:</strong>
                </div>
                <ul style="margin: 0; padding-left: 28px; color: #666; font-size: 14px; line-height: 1.6;">
                    <li>Today's date or a future date will set the schedule starting from planting</li>
                    <li>Previous dates are not allowed for new planting schedules</li>
                    <li>The AI will adjust tasks based on your plant's expected start date</li>
                </ul>
            </div>
        </div>

        <div class="modal-footer" style="display: flex; gap: 10px; padding: 20px;">
            <button class="btn-secondary" onclick="closePlantDatePicker()" style="flex: 1;">Cancel</button>
            <button class="btn-primary" onclick="confirmPlantDate()" style="flex: 1;">✓ Add to My Plants</button>
        </div>
    </div>
</div>

<style>
#plantDatePickerModal {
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
}

#plantDatePickerModal.hidden {
    display: none !important;
}

#plantDatePickerModal:not(.hidden) {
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
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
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
    font-size: 18px;
    color: #333;
}

.modal-close {
    background: none;
    border: none;
    font-size: 24px;
    cursor: pointer;
    color: #999;
    padding: 0;
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    transition: all 0.2s ease;
}

.modal-close:hover {
    background: #f0f0f0;
    color: #333;
}

.modal-body {
    padding: 30px 20px;
}

.modal-footer {
    display: flex;
    gap: 10px;
    padding: 20px;
    border-top: 1px solid #e0e0e0;
}

.btn-primary, .btn-secondary {
    padding: 12px 20px;
    border: none;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    flex: 1;
}

.btn-primary {
    background: #4CAF50;
    color: white;
}

.btn-primary:hover {
    background: #45a049;
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(76, 175, 80, 0.3);
}

.btn-secondary {
    background: #e0e0e0;
    color: #333;
}

.btn-secondary:hover {
    background: #d0d0d0;
}

input[type="date"] {
    color-scheme: light;
}

input[type="date"]::-webkit-calendar-picker-indicator {
    cursor: pointer;
}
</style>
