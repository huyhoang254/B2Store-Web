<?php
/**
 * Script Protection System
 * Encrypts and protects Lua scripts with license validation
 */

class ScriptProtector {
    private $licenseKey;
    private $lockedIP;
    private $validationUrl;
    
    public function __construct($licenseKey, $lockedIP, $validationUrl) {
        $this->licenseKey = $licenseKey;
        $this->lockedIP = $lockedIP;
        $this->validationUrl = $validationUrl;
    }
    
    /**
     * Protect a ZIP file containing Lua scripts
     */
    public function protectZipFile($zipPath, $outputPath) {
        $zip = new ZipArchive();
        
        if ($zip->open($zipPath) !== TRUE) {
            throw new Exception("Cannot open ZIP file");
        }
        
        // Create temporary directory for processing
        $tempDir = sys_get_temp_dir() . '/script_protection_' . uniqid();
        mkdir($tempDir, 0777, true);
        
        // Extract all files
        $zip->extractTo($tempDir);
        $zip->close();
        
        // Process all Lua files
        $this->processDirectory($tempDir);
        
        // Create new protected ZIP
        $newZip = new ZipArchive();
        if ($newZip->open($outputPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== TRUE) {
            throw new Exception("Cannot create output ZIP");
        }
        
        // Add all files to new ZIP
        $this->addDirectoryToZip($newZip, $tempDir, '');
        $newZip->close();
        
        // Cleanup
        $this->deleteDirectory($tempDir);
        
        return true;
    }
    
    /**
     * Process all Lua files in directory
     */
    private function processDirectory($dir) {
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir),
            RecursiveIteratorIterator::SELF_FIRST
        );
        
        foreach ($files as $file) {
            if ($file->isFile() && strtolower($file->getExtension()) === 'lua') {
                $this->protectLuaFile($file->getPathname());
            }
        }
    }
    
    /**
     * Protect a single Lua file
     */
    private function protectLuaFile($filePath) {
        $content = file_get_contents($filePath);
        
        // Skip if already protected
        if (strpos($content, 'TC_HUB_PROTECTED') !== false) {
            return;
        }
        
        // Generate protection header
        $protectionHeader = $this->generateProtectionHeader();
        
        // Obfuscate the original content
        $obfuscatedContent = $this->obfuscateCode($content);
        
        // Combine protection + obfuscated code
        $protectedContent = $protectionHeader . "\n\n" . $obfuscatedContent;
        
        // Write protected file
        file_put_contents($filePath, $protectedContent);
    }
    
    /**
     * Generate license validation header
     */
    private function generateProtectionHeader() {
        $licenseKey = $this->licenseKey;
        $validationUrl = $this->validationUrl;
        $lockedIP = $this->lockedIP;
        
        // Obfuscate the validation code
        $header = <<<LUA
-- TC HUB PROTECTED SCRIPT
-- License: {$licenseKey}
-- Locked IP: {$lockedIP}
-- DO NOT MODIFY OR REDISTRIBUTE

local _TC_HUB_PROTECTED = true
local _LICENSE_KEY = "{$licenseKey}"
local _VALIDATION_URL = "{$validationUrl}"

-- License validation function
local function _ValidateLicense()
    local success, result = pcall(function()
        PerformHttpRequest(_VALIDATION_URL, function(statusCode, response, headers)
            if statusCode ~= 200 then
                print("^1[TC-HUB] LICENSE ERROR: Cannot reach validation server^0")
                while true do Citizen.Wait(0) end
            end
            
            local data = json.decode(response)
            if not data or not data.valid then
                print("^1[TC-HUB] LICENSE ERROR: " .. (data and data.error or "Invalid license") .. "^0")
                print("^1[TC-HUB] This script is protected and locked to IP: {$lockedIP}^0")
                print("^1[TC-HUB] Contact TC-Hub support if you believe this is an error^0")
                while true do Citizen.Wait(0) end
            end
        end, "POST", json.encode({license_key = _LICENSE_KEY}), {["Content-Type"] = "application/json"})
    end)
    
    if not success then
        print("^1[TC-HUB] LICENSE ERROR: Validation failed^0")
        while true do Citizen.Wait(0) end
    end
end

-- Validate on startup
Citizen.CreateThread(function()
    _ValidateLicense()
    
    -- Re-validate every 30 minutes
    while true do
        Citizen.Wait(1800000) -- 30 minutes
        _ValidateLicense()
    end
end)

-- Anti-tamper check
Citizen.CreateThread(function()
    while true do
        Citizen.Wait(60000) -- 1 minute
        if not _TC_HUB_PROTECTED then
            print("^1[TC-HUB] TAMPER DETECTED: Script protection removed^0")
            while true do Citizen.Wait(0) end
        end
    end
end)

LUA;
        
        return $header;
    }
    
    /**
     * Obfuscate Lua code
     */
    private function obfuscateCode($code) {
        // Multi-layer obfuscation
        
        // Layer 1: Base64 encode
        $encoded = base64_encode($code);
        
        // Layer 2: Split into chunks and shuffle
        $chunks = str_split($encoded, 100);
        $chunkMap = [];
        foreach ($chunks as $i => $chunk) {
            $chunkMap[$i] = base64_encode($chunk);
        }
        
        // Layer 3: Generate loader code
        $loaderCode = $this->generateLoader($chunkMap);
        
        return $loaderCode;
    }
    
    /**
     * Generate loader code for obfuscated script
     */
    private function generateLoader($chunkMap) {
        $chunksJson = json_encode($chunkMap);
        
        $loader = <<<LUA
-- Obfuscated by TC-Hub Protection System
local _chunks = json.decode('{$chunksJson}')
local _decoded = ""

for i = 0, #_chunks do
    if _chunks[tostring(i)] then
        local chunk = _chunks[tostring(i)]
        local decoded_chunk = ""
        
        -- Base64 decode (simple implementation)
        local b64chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789+/'
        local function base64_decode(data)
            data = string.gsub(data, '[^'..b64chars..'=]', '')
            return (data:gsub('.', function(x)
                if (x == '=') then return '' end
                local r,f='',(b64chars:find(x)-1)
                for i=6,1,-1 do r=r..(f%2^i-f%2^(i-1)>0 and '1' or '0') end
                return r;
            end):gsub('%d%d%d?%d?%d?%d?%d?%d?', function(x)
                if (#x ~= 8) then return '' end
                local c=0
                for i=1,8 do c=c+(x:sub(i,i)=='1' and 2^(8-i) or 0) end
                return string.char(c)
            end))
        end
        
        decoded_chunk = base64_decode(chunk)
        _decoded = _decoded .. decoded_chunk
    end
end

-- Decode final layer
local function base64_decode(data)
    local b64chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789+/'
    data = string.gsub(data, '[^'..b64chars..'=]', '')
    return (data:gsub('.', function(x)
        if (x == '=') then return '' end
        local r,f='',(b64chars:find(x)-1)
        for i=6,1,-1 do r=r..(f%2^i-f%2^(i-1)>0 and '1' or '0') end
        return r;
    end):gsub('%d%d%d?%d?%d?%d?%d?%d?', function(x)
        if (#x ~= 8) then return '' end
        local c=0
        for i=1,8 do c=c+(x:sub(i,i)=='1' and 2^(8-i) or 0) end
        return string.char(c)
    end))
end

local _final_code = base64_decode(_decoded)

-- Execute the original code
local _func, _err = load(_final_code)
if not _func then
    print("^1[TC-HUB] ERROR: Failed to load protected script^0")
    print("^1" .. tostring(_err) .. "^0")
    return
end

_func()

LUA;
        
        return $loader;
    }
    
    /**
     * Add directory to ZIP recursively
     */
    private function addDirectoryToZip($zip, $dir, $zipPath) {
        $files = scandir($dir);
        
        foreach ($files as $file) {
            if ($file === '.' || $file === '..') continue;
            
            $filePath = $dir . '/' . $file;
            $zipFilePath = $zipPath ? $zipPath . '/' . $file : $file;
            
            if (is_dir($filePath)) {
                $zip->addEmptyDir($zipFilePath);
                $this->addDirectoryToZip($zip, $filePath, $zipFilePath);
            } else {
                $zip->addFile($filePath, $zipFilePath);
            }
        }
    }
    
    /**
     * Delete directory recursively
     */
    private function deleteDirectory($dir) {
        if (!is_dir($dir)) return;
        
        $files = array_diff(scandir($dir), ['.', '..']);
        foreach ($files as $file) {
            $path = $dir . '/' . $file;
            is_dir($path) ? $this->deleteDirectory($path) : unlink($path);
        }
        
        rmdir($dir);
    }
}

// Usage example (called from vip-download.php)
function protectScriptForDownload($originalZipPath, $licenseKey, $lockedIP, $validationUrl) {
    $protector = new ScriptProtector($licenseKey, $lockedIP, $validationUrl);
    
    $outputPath = sys_get_temp_dir() . '/protected_' . basename($originalZipPath);
    $protector->protectZipFile($originalZipPath, $outputPath);
    
    return $outputPath;
}
?>
