<!-- Schedule Calendar Modal -->
<div id="scheduleCalendarModal" class="modal-overlay hidden" onclick="closeScheduleCalendar(event)">
    <div class="modal-content" onclick="event.stopPropagation()">
        <div class="modal-header">
            <h2>Care Schedule - <span id="modalPlantName"></span></h2>
            <button class="modal-close" onclick="closeScheduleCalendar()">✕</button>
        </div>

        <div class="modal-body">
            <div id="scheduleGenerationStatus" class="schedule-generation-status hidden" role="status" aria-live="polite">
                <div id="scheduleGenerationMessage">Generating schedule...</div>
                <button type="button" id="retryScheduleGenerationBtn" class="btn-secondary hidden" onclick="regenerateScheduleForCurrentPlant()">Retry</button>
            </div>

            <div id="scheduleCalendarView">
                <!-- Calendar Navigation -->
                <div class="calendar-nav">
                    <button id="prevMonth" onclick="previousMonth()">← Previous</button>
                    <div class="month-year-display">
                        <span id="monthYearDisplay"></span>
                    </div>
                    <button id="nextMonth" onclick="nextMonth()">Next →</button>
                </div>

                <!-- Calendar Grid -->
                <div class="calendar-container">
                    <div class="calendar-weekdays">
                        <div class="weekday">Sun</div>
                        <div class="weekday">Mon</div>
                        <div class="weekday">Tue</div>
                        <div class="weekday">Wed</div>
                        <div class="weekday">Thu</div>
                        <div class="weekday">Fri</div>
                        <div class="weekday">Sat</div>
                    </div>
                    <div class="calendar-grid" id="calendarGrid"></div>
                </div>
            </div>

            <!-- Schedule Statistics -->
            <div class="schedule-stats" id="scheduleStats" style="display: none;">
                <div class="stats-info">
                    <div class="stats-section">
                        <span class="stat-item">
                            <strong id="totalDays">0</strong> days
                        </span>
                        <span class="stat-separator">•</span>
                        <span class="stat-item">
                            <strong id="totalTasks">0</strong> tasks
                        </span>
                    </div>
                </div>
            </div>

            <!-- Task Color Legend -->
            <div class="task-legend">
                <h4>Task Types</h4>
                <div class="legend-items">
                    <div class="legend-item">
                        <span class="legend-dot" style="background: #6b9c5f;"></span>
                        <span>Planting/Sowing</span>
                    </div>
                    <div class="legend-item">
                        <span class="legend-dot" style="background: #2196f3;"></span>
                        <span>Watering</span>
                    </div>
                    <div class="legend-item">
                        <span class="legend-dot" style="background: #ff9800;"></span>
                        <span>Fertilization</span>
                    </div>
                    <div class="legend-item">
                        <span class="legend-dot" style="background: #4caf50;"></span>
                        <span>Pruning</span>
                    </div>
                    <div class="legend-item">
                        <span class="legend-dot" style="background: #f44336;"></span>
                        <span>Harvesting</span>
                    </div>
                    <div class="legend-item">
                        <span class="legend-dot" style="background: #9c27b0;"></span>
                        <span>Pest Control</span>
                    </div>
                    <div class="legend-item">
                        <span class="legend-dot" style="background: #00bcd4;"></span>
                        <span>Care/Inspection</span>
                    </div>
                </div>
            </div>

            <!-- Task Summary -->
            <div class="task-summary" id="taskSummarySection">
                <h3>Tasks for Selected Date</h3>
                <div id="taskList" class="task-list">
                    <p class="no-tasks">Click a date to view tasks</p>
                </div>
            </div>
        </div>

        <div class="modal-footer">
            <button class="btn-primary" id="saveScheduleBtn" onclick="saveSchedulePreferences(event)">💾 Save Schedule</button>
            <button class="btn-secondary" onclick="closeScheduleCalendar()">Close</button>
        </div>
    </div>
</div>

