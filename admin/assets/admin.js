document.addEventListener('click', function (event) {
  var addPaperCase = event.target.closest('[data-add-paper-case]');
  if (addPaperCase) {
    event.preventDefault();
    var paperSection = addPaperCase.closest('.post-submit-section');
    var paperList = paperSection ? paperSection.querySelector('[data-paper-case-list]') : document.querySelector('[data-paper-case-list]');
    var paperTemplate = paperSection ? paperSection.querySelector('[data-paper-case-template]') : document.querySelector('[data-paper-case-template]');
    if (!paperList || !paperTemplate) {
      return;
    }

    var paperIndex = parseInt(paperList.getAttribute('data-next-paper-case-index') || '0', 10);
    var paperWrapper = document.createElement('div');
    paperWrapper.innerHTML = paperTemplate.innerHTML
      .replace(/__INDEX__/g, String(paperIndex))
      .replace(/__NUMBER__/g, String(paperList.querySelectorAll('[data-paper-case-row]').length + 1));
    var paperCard = paperWrapper.firstElementChild;
    if (!paperCard) {
      return;
    }
    paperList.appendChild(paperCard);
    paperList.setAttribute('data-next-paper-case-index', String(paperIndex + 1));
    syncPaperCaseList(paperList);
    var paperFirstInput = paperCard.querySelector('input[name*="[label]"]');
    if (paperFirstInput) {
      paperFirstInput.focus();
    }
    return;
  }

  var removePaperCase = event.target.closest('[data-remove-paper-case]');
  if (removePaperCase) {
    event.preventDefault();
    var paperRow = removePaperCase.closest('[data-paper-case-row]');
    var paperOwnerList = paperRow ? paperRow.closest('[data-paper-case-list]') : null;
    if (paperRow && paperOwnerList) {
      paperRow.remove();
      syncPaperCaseList(paperOwnerList);
    }
    return;
  }

  var addIntroCard = event.target.closest('[data-add-intro-card]');
  if (addIntroCard) {
    event.preventDefault();
    var introBuilder = addIntroCard.closest('.dynamic-form-builder');
    var introList = introBuilder ? introBuilder.querySelector('[data-intro-card-list]') : document.querySelector('[data-intro-card-list]');
    var introTemplate = introBuilder ? introBuilder.querySelector('[data-intro-card-template]') : document.querySelector('[data-intro-card-template]');
    if (!introList || !introTemplate) {
      return;
    }

    var introIndex = parseInt(introList.getAttribute('data-next-intro-card-index') || '0', 10);
    var introWrapper = document.createElement('div');
    introWrapper.innerHTML = introTemplate.innerHTML
      .replace(/__INDEX__/g, String(introIndex))
      .replace(/__NUMBER__/g, String(introList.querySelectorAll('[data-intro-card-row]').length + 1));
    var introCard = introWrapper.firstElementChild;
    if (!introCard) {
      return;
    }
    introList.appendChild(introCard);
    introList.setAttribute('data-next-intro-card-index', String(introIndex + 1));
    syncIntroCardList(introList);
    var introFirstInput = introCard.querySelector('textarea[name*="[text]"]');
    if (introFirstInput) {
      introFirstInput.focus();
    }
    return;
  }

  var removeIntroCard = event.target.closest('[data-remove-intro-card]');
  if (removeIntroCard) {
    event.preventDefault();
    var introRow = removeIntroCard.closest('[data-intro-card-row]');
    var introOwnerList = introRow ? introRow.closest('[data-intro-card-list]') : null;
    if (introRow && introOwnerList) {
      introRow.remove();
      syncIntroCardList(introOwnerList);
    }
    return;
  }

  var addQuestion = event.target.closest('[data-add-question]');
  if (addQuestion) {
    event.preventDefault();
    var builder = addQuestion.closest('.dynamic-form-builder');
    var list = builder ? builder.querySelector('[data-question-list]') : document.querySelector('[data-question-list]');
    var template = builder ? builder.querySelector('[data-question-template]') : document.querySelector('[data-question-template]');
    if (!list || !template) {
      return;
    }

    var index = parseInt(list.getAttribute('data-next-question-index') || '0', 10);
    var wrapper = document.createElement('div');
    wrapper.innerHTML = template.innerHTML.replace(/__INDEX__/g, String(index));
    var card = wrapper.firstElementChild;
    if (!card) {
      return;
    }
    list.appendChild(card);
    list.setAttribute('data-next-question-index', String(index + 1));
    syncQuestionBuilder(list);
    var firstInput = card.querySelector('input[name*="[label]"]');
    if (firstInput) {
      firstInput.focus();
    }
    return;
  }

  var removeQuestion = event.target.closest('[data-remove-question]');
  if (removeQuestion) {
    event.preventDefault();
    var cardToRemove = removeQuestion.closest('[data-question-card]');
    var ownerList = cardToRemove ? cardToRemove.closest('[data-question-list]') : null;
    if (cardToRemove && ownerList) {
      cardToRemove.remove();
      syncQuestionBuilder(ownerList);
    }
    return;
  }

  var modalTrigger = event.target.closest('[data-meeting-modal-open]');
  if (modalTrigger) {
    event.preventDefault();
    var modalId = modalTrigger.getAttribute('data-meeting-modal-open');
    var modal = document.getElementById(modalId);
    if (!modal) {
      return;
    }

    if (modal.parentNode !== document.body) {
      document.body.appendChild(modal);
      modal.setAttribute('data-meeting-modal-root', 'body');
    }

    modal.hidden = false;
    document.body.classList.add('has-meeting-modal');
    var closeButton = modal.querySelector('[data-meeting-modal-close]');
    if (closeButton) {
      closeButton.focus();
    }
    return;
  }

  var previewTrigger = event.target.closest('[data-post-submit-preview-open]');
  if (previewTrigger) {
    event.preventDefault();
    var previewId = previewTrigger.getAttribute('data-post-submit-preview-open');
    var previewModal = document.getElementById(previewId);
    if (!previewModal) {
      return;
    }

    if (previewModal.parentNode !== document.body) {
      document.body.appendChild(previewModal);
      previewModal.setAttribute('data-preview-modal-root', 'body');
    }

    previewModal.hidden = false;
    document.body.classList.add('has-meeting-modal');
    var previewCloseButton = previewModal.querySelector('[data-post-submit-preview-close]');
    if (previewCloseButton) {
      previewCloseButton.focus();
    }
    return;
  }

  var previewClose = event.target.closest('[data-post-submit-preview-close]');
  if (previewClose) {
    event.preventDefault();
    var activePreview = previewClose.closest('[data-post-submit-preview]');
    if (activePreview) {
      activePreview.hidden = true;
      document.body.classList.remove('has-meeting-modal');
    }
    return;
  }

  var modalClose = event.target.closest('[data-meeting-modal-close]');
  if (modalClose) {
    event.preventDefault();
    var activeModal = modalClose.closest('[data-meeting-modal]');
    if (activeModal) {
      activeModal.hidden = true;
      document.body.classList.remove('has-meeting-modal');
    }
    return;
  }

  var trigger = event.target.closest('[data-copy-target]');
  if (!trigger) {
    return;
  }

  var targetId = trigger.getAttribute('data-copy-target');
  var input = document.getElementById(targetId);
  if (!input) {
    return;
  }

  input.focus();
  input.select();
  input.setSelectionRange(0, input.value.length);

  navigator.clipboard.writeText(input.value).then(function () {
    var original = trigger.textContent;
    trigger.textContent = 'Copied';
    window.setTimeout(function () {
      trigger.textContent = original;
    }, 1200);
  }).catch(function () {
    document.execCommand('copy');
  });
});

document.addEventListener('input', function (event) {
  var filter = event.target.closest('[data-channel-filter]');
  if (!filter) {
    return;
  }

  var targetId = filter.getAttribute('data-channel-filter');
  var list = document.querySelector('[data-channel-list="' + targetId + '"]');
  if (!list) {
    return;
  }

  var query = filter.value.trim().toLowerCase();
  Array.prototype.slice.call(list.querySelectorAll('[data-channel-option]')).forEach(function (option) {
    var haystack = option.getAttribute('data-channel-search') || '';
    option.classList.toggle('is-filtered', query !== '' && haystack.indexOf(query) === -1);
  });
});

document.addEventListener('change', function (event) {
  var counselorFilter = event.target.closest('[data-counselor-filter]');
  if (counselorFilter) {
    filterCounselorRows(counselorFilter);
    return;
  }

  var typeSelect = event.target.closest('[data-question-type]');
  if (typeSelect) {
    var card = typeSelect.closest('[data-question-card]');
    if (card) {
      syncQuestionCard(card);
    }
  }
});

function filterCounselorRows(filter) {
  var selectedCode = filter.value.trim().toLowerCase();
  Array.prototype.slice.call(document.querySelectorAll('[data-counselor-row]')).forEach(function (row) {
    var rowCode = row.getAttribute('data-counselor-code') || '';
    row.classList.toggle('is-filtered', selectedCode !== '' && rowCode !== selectedCode);
  });
}

function questionTypeNeedsOptions(type) {
  return type === 'radio' || type === 'checkboxes' || type === 'select';
}

function syncQuestionCard(card) {
  var typeSelect = card.querySelector('[data-question-type]');
  var optionsField = card.querySelector('[data-question-options]');
  if (!typeSelect || !optionsField) {
    return;
  }
  optionsField.classList.toggle('is-hidden', !questionTypeNeedsOptions(typeSelect.value));
}

function syncQuestionBuilder(list) {
  Array.prototype.slice.call(list.querySelectorAll('[data-question-card]')).forEach(function (card, index) {
    var number = card.querySelector('[data-question-number]');
    if (number) {
      number.textContent = String(index + 1);
    }
    syncQuestionCard(card);
  });
}

function syncPaperCaseList(list) {
  Array.prototype.slice.call(list.querySelectorAll('[data-paper-case-row]')).forEach(function (row, index) {
    var number = row.querySelector('[data-paper-case-number]');
    if (number) {
      number.textContent = String(index + 1);
    }
  });
}

function syncIntroCardList(list) {
  Array.prototype.slice.call(list.querySelectorAll('[data-intro-card-row]')).forEach(function (row, index) {
    var number = row.querySelector('[data-intro-card-number]');
    if (number) {
      number.textContent = String(index + 1);
    }
  });
}

document.addEventListener('DOMContentLoaded', function () {
  Array.prototype.slice.call(document.querySelectorAll('[data-question-list]')).forEach(syncQuestionBuilder);
  Array.prototype.slice.call(document.querySelectorAll('[data-paper-case-list]')).forEach(syncPaperCaseList);
  Array.prototype.slice.call(document.querySelectorAll('[data-intro-card-list]')).forEach(syncIntroCardList);
});

document.addEventListener('submit', function (event) {
  var form = event.target;
  if (form.matches('[data-confirm-reset]')) {
    var ok = window.confirm('确认清空所有扫码累计数据吗？这会清空累计唯一扫码和累计总扫码，报名记录不会删除。');
    if (!ok) {
      event.preventDefault();
    }
  }

  if (form.matches('[data-confirm-delete]')) {
    var confirmed = window.confirm('确认删除这条报名记录吗？删除后无法恢复。');
    if (!confirmed) {
      event.preventDefault();
    }
  }
});

document.addEventListener('keydown', function (event) {
  if (event.key !== 'Escape') {
    return;
  }

  var activeModal = document.querySelector('[data-post-submit-preview]:not([hidden]), [data-meeting-modal]:not([hidden])');
  if (activeModal) {
    activeModal.hidden = true;
    document.body.classList.remove('has-meeting-modal');
  }
});

(function () {
  var refreshVersion = document.body ? document.body.getAttribute('data-refresh-version') : '';
  var refreshUrl = document.body ? document.body.getAttribute('data-refresh-url') : '';
  if (!refreshVersion || !refreshUrl || !window.fetch) {
    return;
  }

  var pendingReload = false;
  var markDirty = function (event) {
    var form = event.target && event.target.closest ? event.target.closest('form') : null;
    if (form) {
      form.setAttribute('data-refresh-dirty', '1');
    }
  };
  document.addEventListener('input', markDirty);
  document.addEventListener('change', markDirty);
  document.addEventListener('submit', function (event) {
    if (event.target && event.target.removeAttribute) {
      event.target.removeAttribute('data-refresh-dirty');
    }
  }, true);

  var hasDirtyForm = function () {
    return !!document.querySelector('form[data-refresh-dirty="1"]');
  };

  var reloadWhenSafe = function () {
    if (hasDirtyForm()) {
      pendingReload = true;
      return;
    }
    window.location.reload();
  };

  window.setInterval(function () {
    fetch(refreshUrl + '?t=' + Date.now(), {
      cache: 'no-store',
      credentials: 'same-origin'
    }).then(function (response) {
      return response.ok ? response.json() : null;
    }).then(function (payload) {
      if (!payload || !payload.version || payload.version === refreshVersion) {
        return;
      }
      reloadWhenSafe();
    }).catch(function () {
    });
  }, 15000);

  window.setInterval(function () {
    if (pendingReload && !hasDirtyForm()) {
      window.location.reload();
    }
  }, 2000);
})();
