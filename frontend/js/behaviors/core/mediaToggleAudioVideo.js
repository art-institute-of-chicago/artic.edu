const mediaToggleAudioVideo = function(container) {

  let video;

  function _muted() {
    container.classList.add('s-muted');
    container.setAttribute('aria-label', 'Unmute video');
    container.setAttribute('aria-pressed', 'false');
  }

  function _unmuted() {
    container.classList.remove('s-muted');
    container.setAttribute('aria-label', 'Mute video');
    container.setAttribute('aria-pressed', 'true');
  }

  function _sync() {
    if (video.muted) {
      _muted();
    } else {
      _unmuted();
    }
  }

  function _handleClicks(event) {
    event.preventDefault();
    event.stopPropagation();
    video.muted = !video.muted;
  }

  function _init() {
    video = container.parentNode.querySelector('video');
    if (video) {
      _sync();
      container.addEventListener('click', _handleClicks, false);
      video.addEventListener('volumechange', _sync, false);
    }
  }

  this.destroy = function() {
    if (video) {
      container.removeEventListener('click', _handleClicks);
      video.removeEventListener('volumechange', _sync);
    }
    video = null;
    A17.Helpers.purgeProperties(this);
  };

  this.init = function() {
    _init();
  };
};

export default mediaToggleAudioVideo;
