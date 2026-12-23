import XCTest

// A finger and the keyboard of the phone on the public pages, in the Safari that a visitor has.
// tests/tools/lunara-iphone-finger.cjs builds and starts this (docs/CI.md). Read only.
final class Finger: XCTestCase {
    private let settings = ProcessInfo.processInfo.environment

    private var site: String {
        return settings["LUNARA_NAME"] ?? "live"
    }

    private var folder: URL {
        return URL(fileURLWithPath: settings["LUNARA_OUT"] ?? NSTemporaryDirectory())
    }

    private func say(_ words: String) {
        let line = site + ": " + words + "\n"
        print("FINGER " + line)
        if let file = try? FileHandle(forWritingTo: folder.appendingPathComponent("words.txt")) {
            file.seekToEndOfFile()
            file.write(Data(line.utf8))
            file.closeFile()
        }
    }

    private func rest(_ seconds: TimeInterval) {
        Thread.sleep(forTimeInterval: seconds)
    }

    // Xcode waits before each tap until nothing on the screen moves. A page that plays never gets there,
    // and a tap during the play is the thing to test. So the wait is taken out.
    @objc dynamic func skip(_ animations: Bool) {}
    @objc dynamic func skip(_ animations: Bool, before: Bool) {}
    private static let hurry: Void = {
        guard let process = NSClassFromString("XCUIApplicationProcess") else { return }
        let swaps = [
            ("waitForQuiescenceIncludingAnimationsIdle:", #selector(Finger.skip(_:))),
            ("waitForQuiescenceIncludingAnimationsIdle:isPreEvent:", #selector(Finger.skip(_:before:)))
        ]
        for (theirs, own) in swaps {
            if let old = class_getInstanceMethod(process, NSSelectorFromString(theirs)), let new = class_getInstanceMethod(Finger.self, own) {
                method_setImplementation(old, method_getImplementation(new))
                print("FINGER no " + theirs)
            }
        }
    }()

    @MainActor private func browser() -> XCUIApplication {
        return XCUIApplication(bundleIdentifier: "com.apple.mobilesafari")
    }

    @MainActor private func page() -> XCUIElement {
        return browser().webViews.firstMatch
    }

    @MainActor private func picture(_ what: String) {
        let file = folder.appendingPathComponent(site + "-" + what + ".png")
        do {
            try XCUIScreen.main.screenshot().pngRepresentation.write(to: file)
        } catch {
            say("no picture " + what + ": " + error.localizedDescription)
        }
    }

    @MainActor private func visit(_ path: String, _ seconds: TimeInterval) {
        _ = Finger.hurry
        let address = (settings["LUNARA_SITE"] ?? "https://lunarafilm.com") + path
        browser().open(URL(string: address)!)
        _ = browser().wait(for: .runningForeground, timeout: 60)
        rest(seconds)
    }

    @MainActor private func button(_ start: String) -> XCUIElement {
        return page().buttons.matching(NSPredicate(format: "label BEGINSWITH %@", start)).firstMatch
    }

    /// Films at 4x bring a new row in every third step. Each tap on Pause has to stop the race all the same.
    @MainActor func testPause() {
        visit("/oscars/race/?who=films&measure=wins", 9)
        picture("race")
        if button("Speed").waitForExistence(timeout: 10) {
            button("Speed").tap()
            button("Speed").tap()
        } else {
            say("no Speed button")
            picture("race-stuck")
            return
        }
        var taps = 0
        var stopped = 0
        for round in 1...10 {
            if !page().buttons["Pause"].exists {
                button("Play").tap()
                if !page().buttons["Pause"].waitForExistence(timeout: 4) {
                    say("round \(round): the race does not start")
                    picture("race-stuck")
                    break
                }
            }
            rest(0.4 + 0.13 * Double(round))
            let pause = page().buttons["Pause"]
            if !pause.exists { continue }
            pause.tap()
            if page().buttons["Play"].waitForExistence(timeout: 1.5) {
                taps += 1
                stopped += 1
            } else if page().buttons["Pause"].exists {
                taps += 1
                say("round \(round): the race did not stop")
            }
        }
        picture("race-end")
        say("\(stopped) of \(taps) taps on Pause stopped the race")
    }

    /// The keyboard opens, the matches stand above it, a tap takes one, and a finger reads the years.
    @MainActor func testSearch() {
        visit("/oscars/wall/", 9)
        picture("wall")
        for line in page().debugDescription.split(separator: "\n") where line.contains("Field") || line.contains("Combo") || line.contains("Find a film") {
            say("tree: " + String(line.trimmingCharacters(in: .whitespaces).prefix(170)))
        }
        let safari = browser()
        var field: XCUIElement?
        for candidate in [page().searchFields.firstMatch, page().textFields.firstMatch, page().comboBoxes.firstMatch] {
            if candidate.exists {
                field = candidate
                break
            }
        }
        if let known = field {
            say("the field is at " + String(describing: known.frame))
            known.tap()
        } else {
            say("the field has no known kind")
            safari.coordinate(withNormalizedOffset: CGVector(dx: 0, dy: 0)).withOffset(CGVector(dx: 110, dy: 414)).tap()
        }
        let keyboard = safari.keyboards.firstMatch
        _ = keyboard.waitForExistence(timeout: 8)
        rest(2)
        let tip = safari.buttons["Continue"]
        if tip.exists {
            tip.tap()
            rest(1)
        }
        picture("keyboard")
        say(keyboard.exists ? "the keyboard is at " + String(describing: keyboard.frame) : "no keyboard")
        for letter in ["m", "e", "r"] {
            if keyboard.keys[letter].exists {
                keyboard.keys[letter].tap()
            } else if keyboard.keys[letter.uppercased()].exists {
                keyboard.keys[letter.uppercased()].tap()
            } else {
                say("no key " + letter)
                safari.typeText(letter)
            }
            rest(0.3)
        }
        rest(2)
        picture("matches")
        let match = page().descendants(matching: .any).matching(NSPredicate(format: "label BEGINSWITH 'Meryl Streep'")).firstMatch
        if match.waitForExistence(timeout: 6) {
            say("Meryl Streep is at " + String(describing: match.frame))
            match.tap()
        } else {
            say("no match for Meryl Streep")
        }
        rest(3)
        say(keyboard.exists ? "the keyboard is still open" : "the keyboard is gone")
        picture("chosen")

        let from = safari.coordinate(withNormalizedOffset: CGVector(dx: 0.2, dy: 0.55))
        let to = safari.coordinate(withNormalizedOffset: CGVector(dx: 0.62, dy: 0.56))
        from.press(forDuration: 0.15, thenDragTo: to)
        rest(0.5)
        picture("slide")

        XCUIDevice.shared.orientation = .landscapeLeft
        rest(4)
        picture("side")
        XCUIDevice.shared.orientation = .portrait
        rest(2)
    }
}
