# Third-party notices

Draft. This file currently holds the notices of the native client only; the sections of the
other components are to be added with them. What it lists is taken from the source trees; the
entries marked "not yet listed" have to be generated before anything is distributed
(`docs/CLIENTS.md`, section 5.9).

## Native client (MyTel Remote on RustDesk 1.5.5)

MyTel Remote is a modified build of RustDesk. The notices below have to ship with every client
package.

### RustDesk

- Project: `https://github.com/rustdesk/rustdesk`, tag `1.5.5`, commit `c8fcee54`.
- Licence: GNU Affero General Public License, version 3. The complete licence text is in the
  file `LICENCE` of the project and at `https://www.gnu.org/licenses/agpl-3.0.txt`; reproduce it
  in full in the distributed packages and on the download page.
- Copyright: Purslane Tech Pte. Ltd. and RustDesk contributors.
- Modified by MyTel Remote contributors: the patch series in `clients/mytel-remote/patches/`,
  also licensed under the GNU AGPL v3. The corresponding source of every build is published
  with it (`https://github.com/mytel-one/MytelRemot`).

Libraries inside the RustDesk tree:

| Library | Licence | Copyright notice in the tree |
| --- | --- | --- |
| `libs/hbb_common` (submodule, commit `4aa4ed26`) | No licence file and no `license` field at this commit; distributed as part of RustDesk under the AGPL v3. **Unverified** | none (authors "open-trade") |
| `libs/enigo` | MIT | "Copyright (c) 2017 pythoneer"; full text in `libs/enigo/LICENSE` |
| `libs/scrap` | MIT (declared in `Cargo.toml`) | none |

MIT licence text (for the MIT components above):

```text
Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
SOFTWARE.
```

### Not yet listed

| Component | Where it comes from | What has to be done |
| --- | --- | --- |
| Rust dependencies | `Cargo.lock` of the applied tree | Generate the list of licences from the lock file at release time and add it here and to the packages |
| Flutter and Dart packages | `pubspec.lock` | Same |
| Libraries built by vcpkg (FFmpeg, libvpx, libaom, libopus and the rest) | `vcpkg.json` at the vcpkg commit the workflows pin | List them with their licences; FFmpeg's licence depends on the build flags |
| Flutter SDK and Dart SDK | Flutter 3.24.5 and 3.44.9, pinned in the workflows | BSD-3-Clause; add the notice |
| Custom Flutter engine for Windows x64 | `rustdesk/engine`, release `windows-x64-release.zip` | Verify the licence of the patches and publish their source, or build without it |
| AppRun inside the AppImage | AppImageCrafters/AppRun at the commit pinned in `appimage/build-apprun.sh`, with two patches | Verify the licence and add the notice |
| `create-dmg` | build tool on the macOS runner only | Not distributed; nothing to do |

### Not bundled

The upstream Windows package downloads third-party binaries whose licences were not verified.
They are not included in MyTel Remote packages: the remote printer driver
(`rustdesk_printer_driver_v4-1.4.zip`, `printer_driver_adapter.zip`), the virtual display
driver (`usbmmidd_v2.zip`) and `WindowInjection.dll`
(`rustdesk-org/RustDeskTempTopMostWindow`). Do not add any of them before its licence is
cleared and its notice is listed here.
