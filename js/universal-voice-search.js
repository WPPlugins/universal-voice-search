// *****************************************************************************************************
// *******              speak2web UNIVERSAL VOICE SEARCH                                     ***********
// *******               Get your subscription at                                            ***********
// *******                    https://speak2web.com/plugin#plans                             ***********
// *******               Need support? https://speak2web.com/support                         ***********
// *******               Licensed GPLv2+                                                     ***********
//******************************************************************************************************

(function () {
    'use strict';
    
    // Auto timeout duration to stop listening Mic
    var uvsMicListenAutoTimeoutDuration = null;

    if (typeof(uvsMicListenTimeoutDuration) != 'undefined' && uvsMicListenTimeoutDuration !== null) {
        uvsMicListenAutoTimeoutDuration = parseInt(uvsMicListenTimeoutDuration);
        uvsMicListenAutoTimeoutDuration = isNaN(uvsMicListenAutoTimeoutDuration) ? 8 : uvsMicListenAutoTimeoutDuration;
    } else {
        uvsMicListenAutoTimeoutDuration = 8;
    }

    uvsMicListenAutoTimeoutDuration = (uvsMicListenAutoTimeoutDuration < 8) ? 8 : uvsMicListenAutoTimeoutDuration;
    uvsMicListenAutoTimeoutDuration = (uvsMicListenAutoTimeoutDuration > 20) ? 20 : uvsMicListenAutoTimeoutDuration;
    uvsMicListenAutoTimeoutDuration = uvsMicListenAutoTimeoutDuration * 1000;

    // Local function to clear interval
    function uvsClearTimer(timerInstance) {
        try {
            if (typeof (timerInstance) != 'undefined' && timerInstance !== null && timerInstance != false) {
                clearInterval(timerInstance);
            }
        } catch (err) {/* do nothing for now*/ }
    }

    // sanitize alpha-numeric css values to get numeric value
    function getNumber(number) {
        number = parseInt(number, 10);
        return isNaN(number) || number === null || typeof (number) === 'undefined' ? 0 : number;
    }

    // Function to check if any mic already listening
    function uvsAnyOtherMicListening(uvsExceptionBtnId = null) {
        var uvsOneOfMicListening = false;
        try {
            var uvsAllMicButtons = document.querySelectorAll('button.universal-voice-search-button');

            if (typeof(uvsAllMicButtons) == 'undefined' 
                || uvsAllMicButtons === null 
                || uvsExceptionBtnId == null) { return uvsOneOfMicListening; }

            for (var uvsI = 0; uvsI < uvsAllMicButtons.length; uvsI++) {
                var uvsClassNames = uvsAllMicButtons[uvsI].className;
                var uvsBtnId = uvsAllMicButtons[uvsI].getAttribute('id');

                if (!(typeof(uvsClassNames) != 'undefined' && uvsClassNames.trim() != '')) continue;

                if (uvsClassNames.indexOf('listening') != -1 && uvsExceptionBtnId != uvsBtnId) {
                    uvsOneOfMicListening = true;
                    break;
                }
            }
        } catch (err) {
            uvsOneOfMicListening = false;
        }

        return uvsOneOfMicListening;
    }

    var inputWrapperSelectorsToSeek = [
        'form[role=search]',
        'form[class=searchform]',
        'form[class=search_form]',
        'form[class=search-form]',
        'form[class=searchForm]'
    ];
    var searchInputSelectorsToSeek = [
        'input[name=s]',
        'input[name=search]',
        'input[name=find]',
        'input[type=search]',
        'input[class=search-field]',
        'input[class=search_field]',
        'input[class=searchfield]',
        'input[class=searchField]',
        'input[id=search]',
        'input[id=search-field]',
        'input[id=search_field]',
        'input[id=searchfield]',
        'input[id=searchField]'
    ];

    // Detect and decide event handler for browsers over iOS
    var uvsIOS = !!navigator.platform && /iPad|iPhone|iPod/.test(navigator.platform);
    var uvsMicEventToListen = (uvsIOS === true) ? 'touchend' : 'click';

    // Detect Android OS
    var ua = navigator.userAgent.toLowerCase();
    var isAndroid = ua.indexOf("android") > -1;

    var recordTimer = null;

    var uvsAllFormsOnPage = document.querySelectorAll('form');// Get all forms on a page
    var speechInputWrappers = [];

    // Seek and get forms with search ability
    try {
        for (var vdnI = 0; vdnI < inputWrapperSelectorsToSeek.length; vdnI++) {
            speechInputWrappers = document.querySelectorAll(inputWrapperSelectorsToSeek[vdnI]);

            if (speechInputWrappers.length > 0) { break; }
        }
    } catch (err) { speechInputWrappers = []; }

    // Override 'speechInputWrappers' to cover missing forms from page
    if (speechInputWrappers.length < uvsAllFormsOnPage.length) {
        speechInputWrappers = null;
        speechInputWrappers = uvsAllFormsOnPage;
    }

    [].forEach.call(speechInputWrappers, function (speechInputWrapper, index) {
        var inputEl = null;
        var recognizing = false;

        try {
            // Get input field intented for search feature on page
            for (var uvsI = 0; uvsI < searchInputSelectorsToSeek.length; uvsI++) {
                inputEl = speechInputWrapper.querySelector(searchInputSelectorsToSeek[uvsI]);

                if (inputEl !== null) { break; }
            }

            // Get submit button
            let formSubmitBtnEl = speechInputWrapper.querySelector("input[type=submit]");

            if (formSubmitBtnEl === null) { 
                formSubmitBtnEl = speechInputWrapper.querySelector("button[type=submit]");
            }

            if (formSubmitBtnEl !== null) {
                speechInputWrapper.addEventListener('submit', function(submitEvent) {
                    // If mic is listening then abort form submition
                    if (recognizing == true) {
                        submitEvent.preventDefault();
                    }
                }, false);

                 // Remove any overlapping icon from submit button of search form                   
                try {
                    let submitButtonChildNodes = formSubmitBtnEl.querySelectorAll('img, svg');
                    
                    for (let j = 0; j < submitButtonChildNodes.length; j++) {
                        let submitBtnChildNode = submitButtonChildNodes[j];
                        submitBtnChildNode.classList.add('uvs-hide-element');
                    }
                } catch(err) {
                    // do nothing for now
                }
            }
        } catch (err) { inputEl = null; }

        // If search input field not found then continue
        if (null === inputEl) { return; }
        
        try {
            // Try to show the form temporarily so we can calculate the sizes
            var speechInputWrapperStyle = speechInputWrapper.getAttribute('style');
            var havingInlineStyle = (typeof(speechInputWrapperStyle) != 'undefined' 
                && speechInputWrapperStyle !== null && speechInputWrapperStyle.trim() != '') ? true : false;
            speechInputWrapperStyle = (havingInlineStyle) ? speechInputWrapperStyle + ';' : '';
            speechInputWrapper.setAttribute('style', speechInputWrapperStyle + 'display: block !important');
            speechInputWrapper.classList.add('universal-voice-search-wrapper');
            speechInputWrapper.classList.add('uvs-sanitize-form-wrapper');

            // Add some markup as a button to the search form
            var micBtn = document.createElement('button');
            micBtn.setAttribute('type', 'button');
            micBtn.setAttribute('class', 'universal-voice-search-button');
            micBtn.setAttribute('id', 'universal-voice-search-button' + index);
            micBtn.appendChild(document.createTextNode(universal_voice_search.button_message));

             // Add mic image icon
            var uvsMicIcon = document.createElement('img');
            uvsMicIcon.setAttribute('src', uvsImagesPath + 'uvs_mic.svg');
            uvsMicIcon.setAttribute('class', 'uvs-mic-image');

            micBtn.appendChild(uvsMicIcon);

            var inputHeight = getNumber(inputEl.offsetHeight);// Get search input height
            var buttonSize = getNumber(0.8 * inputHeight);

            // Set default mic button size to 35px when button size calculated to 0 or unknown
            if (getNumber(buttonSize) == 0) { inputHeight = buttonSize = 35; }

            var micbtnPositionTop = getNumber(0.1 * inputHeight);

            // Size and position of complete mic button
            var inlineStyle = 'top: ' + micbtnPositionTop + 'px; ';
            inlineStyle += 'height: ' + buttonSize + 'px !important; ';
            inlineStyle += 'width: ' + buttonSize + 'px !important; ';
            inlineStyle += 'z-index: 999 !important; margin-left: 3px !important; border-radius: 50% !important;  border: 2px solid #ffff !important;';
            micBtn.setAttribute('style', inlineStyle);

            // Create Wrapper to wrap around input search field like a elastic band
            var wrapper = document.createElement('div');
            let inputCurrentStyle = window.getComputedStyle(inputEl);
            wrapper.setAttribute('class', 'uvs-mic-band');
            wrapper.setAttribute('onclick', 'return false');
            wrapper.style.width = inputCurrentStyle.width;
            inputEl.insertAdjacentElement('beforebegin', wrapper);// Place wrapper before input search field

            // Set parent element's (parent of inputEl) display stack order higher 
            // To handle overlapped submit button on mic icon
            var parentEl = inputEl.parentNode.nodeName;

            if (typeof(parentEl) != 'undefined' && parentEl !== null && parentEl.length != 0) {
                parentEl = parentEl.toLowerCase();

                if (parentEl != 'form') {
                    inputEl.parentNode.style.zIndex = 1;
                }
            }

            // Append search input field element inside a wrapper band
            wrapper.appendChild(inputEl);

            // Place mic button/icon exact before search input field element
            inputEl.insertAdjacentElement('beforebegin', micBtn);
            inputEl.classList.add('uvs-mic-band');

            // Reset form style again
            speechInputWrapper.setAttribute('style', speechInputWrapperStyle);
            
            // Setup recognition
            var finalTranscript = '';
            var final_transcript = "";
            var ignore_onend;

            if ('webkitSpeechRecognition' in window) {
                var recognition = new webkitSpeechRecognition();
                recognition.continuous = true;
                recognition.interimResults = true;

                recognition.onstart = function () {
                    recognizing = true;
                };

                recognition.onerror = function (event) {
                    uvsClearTimer(recordTimer);
                    micBtn.classList.remove('listening');
                    recognizing = false;

                    if (event.error == 'no-speech') {
                        inputEl.placeholder = uvsAlternativeResponse['notAudible'];
                        tts(uvsAlternativeResponse['notAudible'], function(){});
                        ignore_onend = true;
                    }
                    if (event.error == 'audio-capture') {
                        inputEl.placeholder = "I am unable to access the microphone.";
                        ignore_onend = true;
                    }
                    if (event.error == 'not-allowed') {
                        inputEl.placeholder = "Your browser security doesn't allow me to access the mic.";
                        micBtn.style.setProperty("color", "white");
                        ignore_onend = true;
                    }
                };

                function processEnd() {
                    recognizing = false;

                    if (ignore_onend) { return; }
                    
                    finalTranscript = final_transcript;   
                    micBtn.classList.remove('listening');
                    micBtn.style.setProperty("color", "white");               
                    
                    if (typeof(finalTranscript) != 'undefined' && finalTranscript.length != 0) {
                        inputEl.value = final_transcript;

                        tts(uvsAlternativeResponse['basic'], function () {
                            speechInputWrapper.submit();
                        });
                    } else {
                        tts(uvsAlternativeResponse['notAudible'], function(){});
                        inputEl.placeholder = " Say it again ....";
                    }
                };

                recognition.onend = function () {
                    if (isAndroid) {
                        processEnd();
                    }
                };

                recognition.onresult = function (event) {
                    let interim_transcript = '';
                    
                    if (typeof (event.results) == 'undefined') {
                        recognition.onend = null;
                        recognition.stop();
                        inputEl.placeholder = "I am unable to hear you.";
                        tts(uvsAlternativeResponse['micConnect'], function () { });
                        return;
                    }

                    for (var i = event.resultIndex; i < event.results.length; ++i) {
                        if (event.results[i].isFinal) {
                            final_transcript = event.results[i][0].transcript;
                            
                            if (isAndroid == false) {
                                processEnd();
                                recognition.stop();
                            }                        
                        } else {
                            interim_transcript += event.results[i][0].transcript;
                            inputEl.value = interim_transcript;
                        }
                    }
                };

                micBtn.addEventListener(uvsMicEventToListen, function (event) {
                    // micBtn.onclick = function (event) {
                    if (uvsAnyOtherMicListening(micBtn.getAttribute('id')) === true) return;

                    // Deny recording if microphone is not accessible
                    var micButtonInteracted = document.getElementById("universal-voice-search-button" + index);
                    var classNamesInContext = micButtonInteracted.className;

                    // Set interval for 20 seconds when mic is in reset/fresh state ie: when user clicked mic for recording to start
                    if (!(typeof (classNamesInContext) != 'undefined' && classNamesInContext !== null
                        && classNamesInContext.indexOf('listening') != -1)) {
                        recordTimer = setInterval(function () {
                            // Get updated list of class attached with interacted mic. As interval having its own running context
                            var updatedClassNames = micButtonInteracted.className;

                            // Trigger a click to reset and end recording. As user did not end manually.
                            if (typeof (updatedClassNames) != 'undefined' && updatedClassNames !== null
                                && updatedClassNames.indexOf('listening') != -1) {
                                micButtonInteracted.click();
                            }

                            // clear the record timer interval
                            uvsClearTimer(recordTimer);
                            recordTimer = false;
                        }, uvsMicListenAutoTimeoutDuration);
                    }

                    if (recognizing) {
                        if (isAndroid == false) {
                            processEnd();
                            recognition.stop();
                        }
                    } else {
                        micBtn.classList.add('listening');
                        event.preventDefault();
                        tts_stop();
                        inputEl.value = finalTranscript = '';
                        recognizing = true;
                        recognition.lang = 'en-US';
                        recognition.start();
                        ignore_onend = false;
                    }
                });
            } else {
                //CODE FOR BROWSERS THAT DO NOT SUPPORT STT NATIVLY
                // MUST USE THE BUILT IN MICROPHONE
                micBtn.addEventListener(uvsMicEventToListen, function (event) {
                    if (uvsAnyOtherMicListening(micBtn.getAttribute('id')) === true) return;

                    // Deny recording if microphone is not accessible
                    if (!uvsAudioRecorder || !uvsAudioContext) {
                        uvsInitAudio(function (a) {
                            if (!uvsAudioRecorder || !uvsAudioContext) {
                                alert("can't access the microphone");
                                return false;
                            } else {
                                listenEvent();
                            }
                        });
                    } else {
                        listenEvent();
                    }

                    function listenEvent() {
                        // If API system key is unavailable then acknowledge service unavailability and stop voice navigation.
                        if (!(typeof (uvsXApiKey) != 'undefined' && uvsXApiKey !== null)) {
                            tts(uvsAlternativeResponse['unavailable'], function () { });
                            return false;
                        }

                        // Get current list of class attached with interacted mic button
                        var micButtonInteracted = document.getElementById("universal-voice-search-button" + index);
                        var classNamesInContext = micButtonInteracted.className;

                        // Set interval for 20 seconds when mic is in reset/fresh state ie: when user clicked mic for recording to start
                        if (!(typeof (classNamesInContext) != 'undefined' && classNamesInContext !== null
                            && classNamesInContext.indexOf('listening') != -1)) {
                            recordTimer = setInterval(function () {
                                // Get updated list of class attached with interacted mic. As interval having its own running context
                                var updatedClassNames = micButtonInteracted.className;

                                // Trigger a click to reset and end recording. As user did not end manually.
                                if (typeof (updatedClassNames) != 'undefined' && updatedClassNames !== null
                                    && updatedClassNames.indexOf('listening') != -1) {
                                    micButtonInteracted.click();
                                }

                                // clear the record timer interval
                                uvsClearTimer(recordTimer);
                                recordTimer = false;
                            }, uvsMicListenAutoTimeoutDuration);
                        }

                        // User ending recording by clicking back mic
                        if (recognizing) {
                            // clear the record timer interval when user ending recording
                            uvsClearTimer(recordTimer);

                            // Stop recorder
                            uvsAudioRecorder.stop();

                            // Stop access to audio resource
                            uvsStopAudio();

                            //replace recording with mic icon
                            micBtn.classList.remove('listening');

                            micBtn.style.setProperty("color", "white");
                            inputEl.placeholder = " Transcribing ....";

                            tts("", function () {
                                uvsAudioRecorder.getBuffers(function (buffers) {
                                    uvsAudioRecorder.exportWAV(function (blob) {
                                        uvsRecIndex++;

                                        stt(blob, false, function (request) {
                                            if (typeof(request) != 'undefined' && request.length != 0) {
                                                inputEl.value = request;

                                                tts(uvsAlternativeResponse['basic'], function(){
                                                    speechInputWrapper.submit();
                                                });
                                            } else {
                                                tts(uvsAlternativeResponse['notAudible'], function(){});
                                                inputEl.placeholder = " Say it again ....";
                                            }
                                        });
                                    });
                                });
                            });

                            recognizing = false;
                            return;
                        } else {// User started recording by clicking mic
                            micBtn.classList.add('listening');
                            event.preventDefault();

                            tts_stop();
                            inputEl.value = finalTranscript = '';

                            recognizing = true;
                            uvsAudioRecorder.clear();
                            uvsAudioRecorder.record(micButtonInteracted);
                        }
                    }
                }, false); 
            }
        } catch (err) {  /* do nothing */ }
    });
})();