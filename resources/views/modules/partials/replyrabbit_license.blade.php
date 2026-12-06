@php($license = $module['replyrabbit_license'])

@if (!empty($license['settings']))
    | <a href="{{ $license['settings'] }}">{{ __('Settings') }}</a>
@elseif (!empty($license['mailboxes']))
    | <a href="{{ $license['mailboxes'] }}">{{ __('Mailboxes') }}</a>
@endif

@if (Eventy::filter('modules.show_license', true))
    @if (isset($license['key']) && $license['key'] !== '')
        <span>| {{ __('License') }}: <small>{{ $license['key'] }}</small></span>
        @if (!empty($license['remove']))
            <form class="inline-block" method="POST" action="{{ $license['remove'] }}"
                  data-confirm-message="{{ __('Remove the license key from this site?') }}"
                  onsubmit="return window.confirm(this.dataset.confirmMessage)">
                {{ csrf_field() }}
                <button class="btn btn-link btn-xs" type="submit" title="{{ __('Remove License') }}" aria-label="{{ __('Remove License') }}">
                    <i class="glyphicon glyphicon-trash" aria-hidden="true"></i>
                </button>
            </form>
        @elseif (!empty($license['read_only']))
            <small>{{ __('Managed in server configuration') }}</small>
        @endif
    @elseif (!empty($license['save']))
        <form class="form-inline margin-top-10" method="POST" action="{{ $license['save'] }}">
            {{ csrf_field() }}
            <div class="form-group">
                <label class="sr-only" for="license-key-{{ $module['alias'] }}">{{ __('License Key') }}</label>
                <input class="form-control input-sm" type="text" id="license-key-{{ $module['alias'] }}" name="license_key"
                       placeholder="{{ __('License Key') }}" autocomplete="off" spellcheck="false" maxlength="{{ $module['alias'] === 'facefinder' ? 256 : 500 }}" required>
            </div>
            <button class="btn btn-sm btn-default" type="submit">{{ __('Save License Key') }}</button>
        </form>
    @elseif (array_key_exists('key', $license))
        <span>| {{ __('License') }}: <small>{{ __('No license key saved') }}</small></span>
    @endif
@endif
