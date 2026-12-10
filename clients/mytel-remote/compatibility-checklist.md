# Compatibility test checklist

Tests to run before any MyTel Remote client is released. They compare a MyTel Remote build
with the official RustDesk client, in both directions (MyTel Remote controlling RustDesk, and
RustDesk controlling MyTel Remote). **None of these tests has been run.** Fill in the result and
the evidence columns; a release needs every row of the mandatory section passing.

## Setup

Record for every run:

| Item | Value |
| --- | --- |
| MyTel Remote build (artefact name and SHA-256 from `SHA256SUMS`) | |
| Edition under test (universal, official) | |
| Official RustDesk version, 1.5.x line (exact version) | |
| Official RustDesk version, 1.4.x line (exact version) | |
| Server software and version (ID, relay, API) | |
| Controller: operating system and version | |
| Controlled: operating system and version | |
| Network between the two (same LAN, different networks, NAT type) | |
| Date and tester | |

Run every test in two network situations: both devices able to reach each other directly (direct
connection) and both behind NAT (relay connection). Repeat the controller and controlled roles
with the official client on each side.

The client reports version 1.5.5 to peers and servers, because that is the wire version of the
RustDesk it is built from. RustDesk gates some features on the peer version (file copy and paste
from 1.3.8, resumable file transfer from 1.4.2, relative mouse mode from 1.4.5, cursor shape
from 1.5.0), so against a 1.4.x peer some rows are expected to fall back; record what happens.

## Mandatory before a release

| # | Test | Steps | Expected | Result |
| --- | --- | --- | --- | --- |
| C1 | Direct connection | Enter the peer ID or IP, connect | Session opens over a direct connection in both directions | |
| C2 | Relay connection | Same, with NAT on both sides | Session opens through the relay server | |
| C3 | Session with each supported peer | Connect to 1.5.x and to 1.4.x official clients | Video, keyboard and mouse work; degraded features are listed | |
| C4 | Password and unattended access | Set a permanent password on the controlled side, reconnect | The password is accepted; a wrong password is refused with a clear message | |
| C5 | Accept and view, accept and control | Request permission on the controlled side | Each mode works and can be switched during the session | |
| C6 | Keyboard | Type text, use shortcuts and modifier keys, also with a non-US layout | Correct characters reach the peer; shortcuts are not stuck | |
| C7 | Mouse | Move, click, drag, scroll, right click, relative mouse mode | All work; the cursor does not jump | |
| C8 | Clipboard, controller to peer | Copy text (Latin and Persian) on the controller, paste on the peer | Text arrives unchanged | |
| C9 | Clipboard, peer to controller | Same in the other direction | Text arrives unchanged | |
| C10 | File transfer | Transfer a large file in both directions, and a file with a Persian name | Complete, content identical (compare checksums) | |
| C11 | Address book | Add, edit and remove a peer; create a group; sync with the API server (Official edition) | Entries persist; sync works only when an API server is configured | |
| C12 | Permissions on the controlled side | Screen recording, accessibility, input monitoring (macOS), screen capture (Android, iOS), administrator (Windows) | The client asks for each permission and explains it; refusing does not break other features | |
| C13 | Session end | Close from each side, also while a file transfer runs | Both sides return to the home screen without a crash | |

## Installation and coexistence with an official client

| # | Test | Steps | Expected | Result |
| --- | --- | --- | --- | --- |
| I1 | Fresh install | Install the package for the platform | Installs as MyTel Remote with its own icons; no RustDesk name in the installer | |
| I2 | Side by side with RustDesk | Install the official client and MyTel Remote on the same device | Both install, both run at the same time, each keeps its own ID, settings and logs | |
| I3 | Uninstall | Uninstall MyTel Remote | The official client and its settings are untouched | |
| I4 | Upgrade | Install over an older MyTel Remote build | Settings are kept; the package version increases | |
| I5 | Unsigned artefact | Open the installed application | Windows and macOS show their warnings for unsigned software, as documented | |

## Persian and right-to-left interface

Rendering is unverified on every platform until these rows are filled in.

| # | Test | Steps | Expected | Result |
| --- | --- | --- | --- | --- |
| P1 | Persian selected in Settings | Set the language to Persian on a non-Persian system | Every screen is laid out right-to-left: home, settings, session toolbar, dialogs | |
| P2 | Persian system language | Start with the system language set to Persian, app language on automatic | Same as P1 | |
| P3 | Mixed text | Show an ID, an IP address, a URL, a version and a file path in a Persian sentence | These stay left-to-right and readable; copying them gives the right text | |
| P4 | Text fields | Type Persian in the ID box, the password box and the address book | Text is entered, edited and deleted correctly; the caret stays in the right place | |
| P5 | Icons with a direction | Arrows, back buttons, chevrons in navigation | They point the right way for a right-to-left layout | |
| P6 | Long strings | Open the About box, the permission tips and the session menus | No truncated or overlapping text on a phone and on a desktop | |
| P7 | No untranslated string | Walk through every screen | Every text is Persian; no internal key is shown | |

## Edition behaviour

| # | Test | Steps | Expected | Result |
| --- | --- | --- | --- | --- |
| E1 | Universal edition without a server | Start it with no server configured and watch its network traffic | At start-up it contacts no server. Only when a connection is attempted may it ask public STUN servers for its IPv6 address (if IPv6 hole punching is enabled in Settings); nothing else | |
| E2 | Universal edition with a server | Configure an ID server, relay and key | It registers and connects; nothing else is contacted | |
| E3 | No update download | Use the client for an hour, then check Settings and the About box | Nothing is downloaded or installed automatically; the About box only offers a link to the releases page | |
| E4 | Official edition | Start it with no server configured | It uses the built-in servers of the edition | |
