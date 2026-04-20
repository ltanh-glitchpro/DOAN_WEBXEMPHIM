(function () {
    var apiUrl = 'application/api_voice_search.php';
    var activeSession = null;
    var statusTimers = {};
    var voiceConfig = window.voiceSearchConfig || {};
    var hasSpeechApiKey = !!voiceConfig.hasSpeechApiKey;

    function byId(id) {
        return document.getElementById(id);
    }

    function escapeHtml(value) {
        return String(value || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function formatRating(value) {
        var parsed = parseFloat(value || 0);
        return isNaN(parsed) ? '0.0' : parsed.toFixed(1);
    }

    function setStatus(context, message, type) {
        var statusEl = context === 'mobile' ? byId('voiceSearchStatusMobile') : byId('voiceSearchStatus');
        if (!statusEl) {
            return;
        }

        if (statusTimers[context]) {
            window.clearTimeout(statusTimers[context]);
            statusTimers[context] = null;
        }

        statusEl.textContent = message || '';
        statusEl.className = 'voice-search-status';

        if (!message) {
            return;
        }

        statusEl.classList.add('is-visible');
        if (type === 'error') {
            statusEl.classList.add('is-error');
        } else if (type === 'success') {
            statusEl.classList.add('is-success');
            statusTimers[context] = window.setTimeout(function () {
                setStatus(context, '', null);
            }, 2500);
        }
    }

    function getButton(context) {
        return context === 'mobile' ? byId('voiceSearchBtnMobile') : byId('voiceSearchBtn');
    }

    function setRecordingState(context, isRecording) {
        var button = getButton(context);
        if (!button) {
            return;
        }

        button.classList.toggle('is-recording', !!isRecording);
        button.setAttribute('aria-pressed', isRecording ? 'true' : 'false');
    }

    function renderPcResults(transcript, movies) {
        var container = byId('searchSuggestions');
        var input = byId('searchInput');
        if (!container || !input) {
            return;
        }

        input.value = transcript;

        if (!movies.length) {
            container.innerHTML = '<div class="suggestion-item" style="justify-content:center;color:#888;">Khong tim thay phim phu hop.</div>';
            container.style.display = 'block';
            return;
        }

        var html = movies.slice(0, 5).map(function (movie) {
            return '' +
                '<a href="chitiet.php?slug=' + encodeURIComponent(movie.ten_khong_dau || '') + '" class="suggestion-item">' +
                    '<img src="' + escapeHtml(movie.anh_bia || '') + '" onerror="this.src=\'https://via.placeholder.com/40x55\'">' +
                    '<div class="suggestion-info">' +
                        '<h4>' + escapeHtml(movie.ten_phim || '') + '</h4>' +
                        '<span>' + escapeHtml(movie.nam_phat_hanh || '') + ' • ⭐ ' + formatRating(movie.danh_gia) + '</span>' +
                    '</div>' +
                '</a>';
        }).join('');

        html += '<a href="danh-sach.php?q=' + encodeURIComponent(transcript) + '" class="suggestion-item" style="justify-content:center;color:#ff5e95;font-weight:bold;">Xem tất cả kết quả</a>';
        container.innerHTML = html;
        container.style.display = 'block';
    }

    function renderMobileResults(transcript, movies) {
        var container = byId('resultsSearchMobile');
        var input = byId('inputSearchMobile');
        if (!container || !input) {
            return;
        }

        input.value = transcript;

        if (!movies.length) {
            container.innerHTML = '<p style="text-align:center; color:#666; padding-top:30px;">Khong tim thay phim phu hop.</p>';
            return;
        }

        container.innerHTML = movies.map(function (movie) {
            return '' +
                '<a href="chitiet.php?slug=' + encodeURIComponent(movie.ten_khong_dau || '') + '" class="search-suggest-item-mobile">' +
                    '<img src="' + escapeHtml(movie.anh_bia || '') + '" onerror="this.src=\'https://via.placeholder.com/50x70\'">' +
                    '<div>' +
                        '<div style="font-weight:bold; color:#fff;">' + escapeHtml(movie.ten_phim || '') + '</div>' +
                        '<div style="font-size:12px; color:#888;">' + escapeHtml(movie.nam_phat_hanh || '') + ' • ⭐ ' + formatRating(movie.danh_gia) + '</div>' +
                    '</div>' +
                '</a>';
        }).join('') + '<a href="danh-sach.php?q=' + encodeURIComponent(transcript) + '" style="display:block; text-align:center; padding:15px; color:#ff5e95; font-weight:bold; text-decoration:none; border-top:1px solid #222;">Xem tất cả kết quả</a>';
    }

    function renderResults(context, transcript, movies) {
        if (context === 'mobile') {
            renderMobileResults(transcript, movies);
            return;
        }

        renderPcResults(transcript, movies);
    }

    function stopTracks(stream) {
        if (!stream || !stream.getTracks) {
            return;
        }

        stream.getTracks().forEach(function (track) {
            track.stop();
        });
    }

    async function sendVoiceRequest(payload) {
        var formData = new FormData();
        if (payload.audioBlob) {
            formData.append('audio', payload.audioBlob, 'voice-search.webm');
        }
        if (payload.transcript) {
            formData.append('transcript', payload.transcript);
        }

        var response = await fetch(apiUrl, {
            method: 'POST',
            body: formData
        });

        var result = await response.json();
        if (!response.ok || result.status !== 'success') {
            throw new Error(result.message || 'Không thể xử lí tìm kiếm bằng giọng nói.');
        }

        return result;
    }

    async function uploadAudio(context, audioBlob) {
        setStatus(context, 'Đang xử lí tìm kiếm bằng giọng nói và tìm phim...', null);

        try {
            var result = await sendVoiceRequest({ audioBlob: audioBlob });
            setStatus(context, 'Đã nhận: "' + result.transcript + '"', 'success');
            renderResults(context, result.transcript, result.data || []);
        } catch (error) {
            setStatus(context, error.message, 'error');
        } finally {
            setRecordingState(context, false);
            activeSession = null;
        }
    }

    async function uploadTranscript(context, transcript) {
        setStatus(context, 'Đang tìm phim theo nội dung vừa nhận diện...', null);

        try {
            var result = await sendVoiceRequest({ transcript: transcript });
            setStatus(context, 'Đã nhận: "' + result.transcript + '"', 'success');
            renderResults(context, result.transcript, result.data || []);
        } catch (error) {
            setStatus(context, error.message, 'error');
        } finally {
            setRecordingState(context, false);
            activeSession = null;
        }
    }

    function stopCurrentSession() {
        if (!activeSession) {
            return;
        }

        if (activeSession.stop) {
            activeSession.stop();
        }
    }

    function supportsSpeechRecognition() {
        return !!(window.SpeechRecognition || window.webkitSpeechRecognition);
    }

    async function startMediaRecorder(context) {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia || typeof MediaRecorder === 'undefined') {
            return false;
        }

        var stream = await navigator.mediaDevices.getUserMedia({ audio: true });
        var chunks = [];
        var recorder = new MediaRecorder(stream);

        activeSession = {
            context: context,
            stop: function () {
                if (recorder.state !== 'inactive') {
                    recorder.stop();
                }
            }
        };

        recorder.addEventListener('dataavailable', function (event) {
            if (event.data && event.data.size > 0) {
                chunks.push(event.data);
            }
        });

        recorder.addEventListener('stop', function () {
            stopTracks(stream);
            uploadAudio(context, new Blob(chunks, { type: recorder.mimeType || 'audio/webm' }));
        });

        recorder.start();
        setRecordingState(context, true);
        setStatus(context, 'Đang nghe... nhấn lại để dừng ghi âm.', null);

        window.setTimeout(function () {
            if (activeSession && activeSession.context === context) {
                stopCurrentSession();
            }
        }, 10000);

        return true;
    }

    function startSpeechRecognition(context) {
        var Recognition = window.SpeechRecognition || window.webkitSpeechRecognition;
        if (!Recognition) {
            setStatus(context, 'Trình duyệt không hổ trợ ghi âm hoặc speech recognition.', 'error');
            return;
        }

        var recognition = new Recognition();
        recognition.lang = 'vi-VN';
        recognition.interimResults = false;
        recognition.maxAlternatives = 1;

        activeSession = {
            context: context,
            stop: function () {
                recognition.stop();
            }
        };

        recognition.onstart = function () {
            setRecordingState(context, true);
            setStatus(context, 'Đang nghe... Hãy nói tên phim bạn muốn tìm.', null);
        };

        recognition.onresult = function (event) {
            var transcript = '';
            if (event.results && event.results[0] && event.results[0][0]) {
                transcript = event.results[0][0].transcript || '';
            }
            uploadTranscript(context, transcript);
        };

        recognition.onerror = function (event) {
            setRecordingState(context, false);
            activeSession = null;
            setStatus(context, event.error === 'not-allowed' ? 'Bạn chưa cấp quyền microphone.' : 'Không thể nhận diện giọng nói.', 'error');
        };

        recognition.onend = function () {
            if (activeSession && activeSession.context === context) {
                activeSession = null;
                setRecordingState(context, false);
            }
        };

        recognition.start();
    }

    async function handleVoiceSearch(context) {
        if (activeSession && activeSession.context === context) {
            stopCurrentSession();
            return;
        }

        if (activeSession) {
            stopCurrentSession();
        }

        if (supportsSpeechRecognition()) {
            startSpeechRecognition(context);
            return;
        }

        if (!hasSpeechApiKey) {
            setStatus(context, 'Trình duyệt này chưa hổ trợ và backend chưa được cấu hình speech API.', 'error');
            return;
        }

        try {
            var started = await startMediaRecorder(context);
            if (!started) {
                setStatus(context, 'Không thể khởi tạo ghi âm trên trình duyệt này.', 'error');
            }
        } catch (error) {
            setRecordingState(context, false);
            activeSession = null;
            if (error && error.name === 'NotAllowedError') {
                setStatus(context, 'Bạn chưa cấp quyền microphone.', 'error');
                return;
            }

            setStatus(context, 'Không thể khởi tạo microphone trên trình duyệt này.', 'error');
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        var pcButton = byId('voiceSearchBtn');
        var mobileButton = byId('voiceSearchBtnMobile');

        if (pcButton) {
            pcButton.addEventListener('click', function () {
                handleVoiceSearch('pc');
            });
        }

        if (mobileButton) {
            mobileButton.addEventListener('click', function () {
                handleVoiceSearch('mobile');
            });
        }
    });
})();
