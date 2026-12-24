import XCTest

/// The finger of tests/tools/lunara-iphone.cjs (docs/CI.md). That program writes one small file for each
/// gesture. This test makes the gesture on the glass of the phone, and answers with another file.
final class Finger: XCTestCase {
    @MainActor func testFinger() throws {
        let desk = URL(fileURLWithPath: ProcessInfo.processInfo.environment["LUNARA_DESK"] ?? NSTemporaryDirectory())
        // The home screen is always there, and its coordinates are those of the glass. So no app has to answer here.
        let glass = XCUIApplication(bundleIdentifier: "com.apple.springboard").coordinate(withNormalizedOffset: CGVector(dx: 0, dy: 0))
        let patience: TimeInterval = 1200 // A Mac that has just started can need minutes for the first page.
        var turn = 0
        var last = Date()
        while Date().timeIntervalSince(last) < patience {
            try "done".write(to: desk.appendingPathComponent("done-\(turn).txt"), atomically: true, encoding: .utf8)
            turn += 1
            last = Date()
            var words: [String] = []
            while words.isEmpty && Date().timeIntervalSince(last) < patience {
                let order = try? String(contentsOf: desk.appendingPathComponent("order-\(turn).txt"), encoding: .utf8)
                words = (order ?? "").split(separator: " ").map(String.init)
                if words.isEmpty { Thread.sleep(forTimeInterval: 0.03) }
            }
            let numbers = words.dropFirst().compactMap { Double($0) }
            switch words.first {
            case "tap":
                glass.withOffset(CGVector(dx: numbers[0], dy: numbers[1])).tap()
            case "slide":
                let from = glass.withOffset(CGVector(dx: numbers[0], dy: numbers[1]))
                let to = glass.withOffset(CGVector(dx: numbers[2], dy: numbers[3]))
                from.press(forDuration: numbers.count > 5 ? numbers[5] : 0.05, thenDragTo: to, withVelocity: XCUIGestureVelocity(rawValue: 220), thenHoldForDuration: numbers[4])
            case "side":
                XCUIDevice.shared.orientation = .landscapeLeft
            case "upright":
                XCUIDevice.shared.orientation = .portrait
            default:
                return
            }
        }
    }
}
