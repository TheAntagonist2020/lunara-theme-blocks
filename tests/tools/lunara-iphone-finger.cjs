'use strict';
// Builds tests/tools/iphone/Finger.swift with Xcode and lets it use public pages in the Safari of a
// simulated iPhone: real taps, the real keyboard. Read only. Needs a Mac with Xcode (docs/CI.md).
//   LUNARA_SITES="live=https://lunarafilm.com branch=http://localhost:8080"
const { spawnSync } = require('node:child_process');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const { findPhone, patient, simctl } = require('./lunara-iphone-safari.cjs');

const out = path.resolve(process.env.LUNARA_WATCH_OUT || 'test-results/iphone');
const sites = (process.env.LUNARA_SITES || 'live=https://lunarafilm.com').split(/\s+/).map(entry => entry.split(/=(.*)/).slice(0, 2));
const work = fs.mkdtempSync(path.join(os.tmpdir(), 'finger-'));

const settings = {
    ALWAYS_SEARCH_USER_PATHS: 'NO', CODE_SIGN_IDENTITY: '-', CODE_SIGN_STYLE: 'Automatic', DEBUG_INFORMATION_FORMAT: 'dwarf', GENERATE_INFOPLIST_FILE: 'YES',
    IPHONEOS_DEPLOYMENT_TARGET: '18.0', LD_RUNPATH_SEARCH_PATHS: '$(inherited) @executable_path/Frameworks @loader_path/Frameworks', ONLY_ACTIVE_ARCH: 'YES',
    PRODUCT_BUNDLE_IDENTIFIER: 'com.lunarafilm.finger', PRODUCT_NAME: 'Finger', SDKROOT: 'iphoneos', SWIFT_OPTIMIZATION_LEVEL: '-Onone', SWIFT_VERSION: '5.0', TARGETED_DEVICE_FAMILY: '1'
};

/** An Xcode project with one target: a UI test that belongs to no app. */
function writeProject() {
    const id = n => 'F1' + String(n).padStart(22, '0');
    const text = value => typeof value === 'object' && !Array.isArray(value) ? `{${Object.entries(value).map(([key, item]) => `${JSON.stringify(key)} = ${text(item)};`).join(' ')}}` : Array.isArray(value) ? `(${value.map(item => text(item) + ',').join(' ')})` : JSON.stringify(String(value));
    const list = (configuration) => ({ isa: 'XCConfigurationList', buildConfigurations: [configuration], defaultConfigurationIsVisible: 0, defaultConfigurationName: 'Debug' });
    const objects = {
        [id(1)]: { isa: 'PBXProject', attributes: { BuildIndependentTargetsInParallel: 1, LastUpgradeCheck: 2600 }, buildConfigurationList: id(2), compatibilityVersion: 'Xcode 14.0', developmentRegion: 'en', hasScannedForEncodings: 0, knownRegions: ['en', 'Base'], mainGroup: id(3), productRefGroup: id(4), projectDirPath: '', projectRoot: '', targets: [id(5)] },
        [id(2)]: list(id(6)),
        [id(3)]: { isa: 'PBXGroup', children: [id(7), id(4)], sourceTree: '<group>' },
        [id(4)]: { isa: 'PBXGroup', children: [id(8)], name: 'Products', sourceTree: '<group>' },
        [id(5)]: { isa: 'PBXNativeTarget', buildConfigurationList: id(9), buildPhases: [id(10), id(11)], buildRules: [], dependencies: [], name: 'Finger', productName: 'Finger', productReference: id(8), productType: 'com.apple.product-type.bundle.ui-testing' },
        [id(6)]: { isa: 'XCBuildConfiguration', buildSettings: { SDKROOT: 'iphoneos' }, name: 'Debug' },
        [id(7)]: { isa: 'PBXFileReference', lastKnownFileType: 'sourcecode.swift', path: 'Finger.swift', sourceTree: '<group>' },
        [id(8)]: { isa: 'PBXFileReference', explicitFileType: 'wrapper.cfbundle', includeInIndex: 0, path: 'Finger.xctest', sourceTree: 'BUILT_PRODUCTS_DIR' },
        [id(9)]: list(id(12)),
        [id(10)]: { isa: 'PBXSourcesBuildPhase', buildActionMask: 2147483647, files: [id(13)], runOnlyForDeploymentPostprocessing: 0 },
        [id(11)]: { isa: 'PBXFrameworksBuildPhase', buildActionMask: 2147483647, files: [], runOnlyForDeploymentPostprocessing: 0 },
        [id(12)]: { isa: 'XCBuildConfiguration', buildSettings: settings, name: 'Debug' },
        [id(13)]: { isa: 'PBXBuildFile', fileRef: id(7) }
    };
    const project = path.join(work, 'Finger.xcodeproj');
    fs.mkdirSync(path.join(project, 'xcshareddata/xcschemes'), { recursive: true });
    fs.copyFileSync(path.join(__dirname, 'iphone/Finger.swift'), path.join(work, 'Finger.swift'));
    fs.writeFileSync(path.join(project, 'project.pbxproj'), `// !$*UTF8*$!\n${text({ archiveVersion: 1, classes: {}, objectVersion: 56, objects, rootObject: id(1) })}\n`);
    const test = `<BuildableReference BuildableIdentifier="primary" BlueprintIdentifier="${id(5)}" BuildableName="Finger.xctest" BlueprintName="Finger" ReferencedContainer="container:Finger.xcodeproj"></BuildableReference>`;
    fs.writeFileSync(path.join(project, 'xcshareddata/xcschemes/Finger.xcscheme'), `<?xml version="1.0" encoding="UTF-8"?>
<Scheme LastUpgradeVersion="2600" version="1.7">
   <BuildAction parallelizeBuildables="YES" buildImplicitDependencies="YES">
      <BuildActionEntries>
         <BuildActionEntry buildForTesting="YES" buildForRunning="NO" buildForProfiling="NO" buildForArchiving="NO" buildForAnalyzing="NO">${test}</BuildActionEntry>
      </BuildActionEntries>
   </BuildAction>
   <TestAction buildConfiguration="Debug" selectedDebuggerIdentifier="" selectedLauncherIdentifier="Xcode.IDEFoundation.Launcher.PosixSpawn" shouldUseLaunchSchemeArgsEnv="YES">
      <Testables><TestableReference skipped="NO" parallelizable="NO">${test}</TestableReference></Testables>
   </TestAction>
</Scheme>
`);
}

function xcode(udid, action, extra = [], env = {}) {
    const result = spawnSync('xcodebuild', [action, '-project', path.join(work, 'Finger.xcodeproj'), '-scheme', 'Finger', '-destination', `platform=iOS Simulator,id=${udid}`, '-derivedDataPath', path.join(work, 'built'), ...extra],
        { encoding: 'utf8', maxBuffer: 1 << 28, timeout: 600000, env: { ...process.env, ...env } });
    const log = `${result.stdout}\n${result.stderr}`;
    return { good: result.status === 0, log };
}

async function main() {
    fs.mkdirSync(out, { recursive: true });
    fs.writeFileSync(path.join(out, 'words.txt'), '');
    const device = findPhone(process.env.LUNARA_IPHONE);
    if (!device) throw new Error('This Mac has no simulated iPhone.');
    console.log(`${device.name}, ${device.runtime}`);
    spawnSync('defaults', ['write', 'com.apple.iphonesimulator', 'ConnectHardwareKeyboard', '-bool', 'false']);
    if (device.state !== 'Booted') simctl('boot', device.udid);
    writeProject();
    const built = xcode(device.udid, 'build-for-testing');
    console.log(built.good ? 'The test is built.' : built.log.split('\n').filter(line => /error|warning: |failed/i.test(line)).slice(0, 40).join('\n') || built.log.slice(-6000));
    if (!built.good) { process.exitCode = 1; return; }
    simctl('bootstatus', device.udid, '-b');
    for (const domain of ['com.apple.keyboard.preferences', 'com.apple.Preferences']) spawnSync('xcrun', ['simctl', 'spawn', device.udid, 'defaults', 'write', domain, 'DidShowContinuousPathIntroduction', '-bool', 'true']);
    // The first start of Safari shows a tip and is slow.
    await patient('Open the first page', async () => simctl('openurl', device.udid, 'https://lunarafilm.com/oscars/race/'));
    await new Promise(done => setTimeout(done, 25000));
    for (const [name, site] of sites) {
        const run = xcode(device.udid, 'test-without-building', ['-parallel-testing-enabled', 'NO'], { TEST_RUNNER_LUNARA_NAME: name, TEST_RUNNER_LUNARA_SITE: site, TEST_RUNNER_LUNARA_OUT: out });
        console.log(`${name}: ${run.good ? 'the test ran to its end' : 'the test failed'}`);
        console.log(run.log.split('\n').filter(line => /error:|Test Case|FINGER|Failing|Restarting|crash/i.test(line)).slice(0, 60).join('\n'));
        if (!run.good) { console.log(run.log.slice(-3000)); process.exitCode = 1; }
    }
    console.log(`\n${fs.readFileSync(path.join(out, 'words.txt'), 'utf8')}`);
    for (const file of fs.readdirSync(out).filter(name => name.endsWith('.png')).sort()) {
        const from = path.join(out, file), to = from.replace(/png$/, 'jpg');
        spawnSync('sips', ['--resampleWidth', /-side/.test(file) ? '1748' : '804', '-s', 'format', 'jpeg', '-s', 'formatOptions', '78', from, '--out', to]);
        fs.unlinkSync(from);
        if (process.env.LUNARA_PRINT === 'true') console.log(`::group::${path.basename(to)} as text\n${fs.readFileSync(to).toString('base64')}\n::endgroup::`);
    }
}

main().catch(error => { console.error(error); process.exitCode = 1; });
