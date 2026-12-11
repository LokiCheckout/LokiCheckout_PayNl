# Restrict the PAY. Instore terminal selection on the server

- Date: 2026-12-11
- Status: Accepted

## Context
`TerminalRepository::saveValue()` accepted any terminal from the PAY. terminal list, plus the configured default and pickup (`pinmoment_terminal`) terminals. The "hide terminal selection" setting and the pickup-only purpose of the pickup terminal were only applied in the frontend, so a posted value could start a PIN transaction on any terminal, including the one at the pickup counter.

## Decision
- When `hide_terminal_selection` is enabled and a `default_terminal` is configured, `TerminalRepository::saveValue()` ignores the posted value, and `getValue()` falls back to the default terminal.
- The pickup terminal is only accepted when the customer pays at the pickup location (`InstoreState::isPayAtPickup()`), unless it is also the default terminal.
- `TerminalViewModel::getTerminals()` leaves the pickup terminal out of the list when it can not be chosen.

## Consequences
- Backward compatibility: no public API changes. `TerminalRepository::__construct()` gets an extra `InstoreState` dependency.
- Templates and layout: none; `checkout/payment/method/instore/terminals.phtml` simply renders fewer terminals.
- Behavior: when paying at checkout, the pickup terminal is no longer listed or accepted. With a hidden selection, the default terminal is always used.

## Upgrade notes
Merchants who want customers to pay at checkout on the pickup terminal should set it as the default terminal as well.
