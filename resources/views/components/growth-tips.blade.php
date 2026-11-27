@props(['plant'])

<div class="growth-tips-container">
  <div class="tips-header">
    <h2 class="tips-title">🌱 Growth Tips</h2>
    <p class="tips-subtitle">Indoor and outdoor growing guidance</p>
  </div>

  <!-- Tab Navigation -->
  <div class="tips-tabs">
    <button class="tips-tab-btn active" data-tab="indoor" onclick="switchTab(event, 'indoor', this)">
      <span class="tab-icon">🪴</span>
      <span class="tab-label">Indoor Growth</span>
    </button>
    <button class="tips-tab-btn" data-tab="outdoor" onclick="switchTab(event, 'outdoor', this)">
      <span class="tab-icon">🌳</span>
      <span class="tab-label">Outdoor Growth</span>
    </button>
  </div>

  <!-- Tab Content -->
  <div class="tips-content">
    <!-- Indoor Tips Tab -->
    <div class="tips-panel active" id="indoor-tips">
      @if($plant->indoor_growth_tips)
        <div class="tips-body">
          {!! nl2br(e($plant->indoor_growth_tips)) !!}
        </div>
      @else
        <div class="tips-empty">
          <div class="empty-icon">🪴</div>
          <p class="empty-text">No indoor growth tips available yet.</p>
        </div>
      @endif
    </div>

    <!-- Outdoor Tips Tab -->
    <div class="tips-panel" id="outdoor-tips">
      @if($plant->outdoor_growth_tips)
        <div class="tips-body">
          {!! nl2br(e($plant->outdoor_growth_tips)) !!}
        </div>
      @else
        <div class="tips-empty">
          <div class="empty-icon">🌳</div>
          <p class="empty-text">No outdoor growth tips available yet.</p>
        </div>
      @endif
    </div>
  </div>
</div>

<style>
  .growth-tips-container {
    background: white;
    border-radius: 12px;
    border: 1.5px solid #d4cfc2;
    padding: 1.5rem;
    margin: 1.5rem 0;
    box-shadow: 0 2px 8px rgba(26, 56, 40, 0.05);
  }

  .tips-header {
    margin-bottom: 1.5rem;
  }

  .tips-title {
    font-family: 'Lora', serif;
    font-size: 1.4rem;
    font-weight: 700;
    color: #1a2818;
    margin-bottom: 0.3rem;
  }

  .tips-subtitle {
    font-size: 0.85rem;
    color: #5c6e62;
  }

  /* Tab Navigation */
  .tips-tabs {
    display: flex;
    gap: 0.5rem;
    margin-bottom: 1.5rem;
    border-bottom: 2px solid #f4f0e6;
  }

  .tips-tab-btn {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.75rem 1.25rem;
    border: none;
    background: transparent;
    color: #5c6e62;
    font-size: 0.9rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.25s ease;
    position: relative;
    border-bottom: 3px solid transparent;
    margin-bottom: -2px;
    font-family: 'DM Sans', sans-serif;
  }

  .tips-tab-btn:hover {
    color: #4a5e46;
  }

  .tips-tab-btn.active {
    color: #2d5a3d;
    border-bottom-color: #3d7a50;
  }

  .tab-icon {
    font-size: 1.1rem;
  }

  .tab-label {
    font-size: 0.9rem;
  }

  /* Tab Content */
  .tips-content {
    animation: fadeIn 0.3s ease;
  }

  .tips-panel {
    display: none;
    animation: fadeSlideIn 0.3s ease;
  }

  .tips-panel.active {
    display: block;
  }

  @keyframes fadeSlideIn {
    from {
      opacity: 0;
      transform: translateY(8px);
    }
    to {
      opacity: 1;
      transform: translateY(0);
    }
  }

  @keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
  }

  .tips-body {
    font-size: 0.95rem;
    line-height: 1.8;
    color: #4a5e46;
    word-wrap: break-word;
    white-space: pre-wrap;
  }

  .tips-body p {
    margin: 0.5rem 0;
  }

  .tips-empty {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 2rem;
    text-align: center;
    background: #f7fbf8;
    border-radius: 8px;
    border: 1.5px dashed #d4cfc2;
  }

  .empty-icon {
    font-size: 2.5rem;
    margin-bottom: 0.8rem;
    opacity: 0.6;
  }

  .empty-text {
    font-size: 0.9rem;
    color: #5c6e62;
    margin: 0;
  }

  @media (max-width: 600px) {
    .growth-tips-container {
      padding: 1rem;
    }

    .tips-tabs {
      gap: 0.25rem;
    }

    .tips-tab-btn {
      padding: 0.6rem 0.9rem;
      font-size: 0.85rem;
    }

    .tab-label {
      display: none;
    }

    .tips-body {
      font-size: 0.9rem;
    }
  }
</style>

<script>
  function switchTab(event, tabName, buttonElement) {
    event.preventDefault();

    // Hide all panels
    const panels = document.querySelectorAll('.tips-panel');
    panels.forEach(panel => panel.classList.remove('active'));

    // Remove active class from all buttons
    const buttons = document.querySelectorAll('.tips-tab-btn');
    buttons.forEach(btn => btn.classList.remove('active'));

    // Show selected panel
    const selectedPanel = document.getElementById(tabName + '-tips');
    if (selectedPanel) {
      selectedPanel.classList.add('active');
    }

    // Add active class to clicked button
    buttonElement.classList.add('active');
  }
</script>
