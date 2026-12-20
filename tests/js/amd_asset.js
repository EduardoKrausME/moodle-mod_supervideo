// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Load the same AMD module from the source or distributable directory.
 *
 * @package mod_supervideo
 * @copyright 2026 Eduardo Kraus
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
const fs = require("node:fs");
const path = require("node:path");

function readAmd(name, variant = process.env.SUPERVIDEO_AMD_VARIANT || "src") {
    if (variant !== "src" && variant !== "build") {
        throw new Error("Invalid AMD test variant: " + variant);
    }
    const suffix = variant === "build" ? ".min.js" : ".js";
    return fs.readFileSync(path.join(__dirname, "../..", "amd", variant, name + suffix), "utf8");
}

module.exports = {readAmd};
