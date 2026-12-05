# API User Rights

## Description
This external module allows users with User Rights permission in a project to control access to individual API methods. For example, you can allow a user to access the `Export Reports` method, but not the `Export Records` endpoint.

![Example1](images/api_user_rights_project_page.png)
*Example of the API User Rights link on the project page*

![Example2](images/api_user_rights_selecting_methods.gif)
*API User Rights editor*

![Example3](images/api_user_rights_filtering_methods.gif)
*Filtering methods in the editor*

![Example4](images/api_user_rights_csv_import.gif)
*Importing a CSV file*

![Example5](images/api_user_rights_snapshots_modal.png)
***History snapshots*** - *Snapshots are automatically taken when user rights are updated via CSV import and can manually be taken at any time.*

## Installation
Install through the REDCap Repo

Once installed and enabled in a project, users with User Rights permission (and REDCap administrators) will see a project link called `API User Rights`. This links to a page that allows them to select which API methods they want to allow users to access. As on REDCap's own User Rights page, users who are assigned to a Data Access Group only see and manage users in their own group.

## How API requests are checked

When the module is enabled in a project, every API request made with that project's API tokens is checked before REDCap runs it:

* If the user is allowed to use the requested API method, REDCap handles the request as usual.
* If not, REDCap responds with HTTP 403 and an error message in the format the request asked for (JSON, XML or CSV).
* Requests for API methods this module does not recognize are also rejected. This way, API methods added in future REDCap versions stay blocked until the module is updated to control them.
* A few API endpoints that expose no project data, or that are not tied to a project user, are not checked: field validation types and the device check used by the REDCap Mobile App, Advanced Link authentication, the Tableau connector page, and the MyCap participant endpoint.
* The Mobile App's file upload (`action=import_app`) is controlled by the `Import File` method.
* API methods provided by other external modules (`content=externalModule`) are controlled by REDCap's own *API Modules* user right, not by this module.

Besides REDCap's standard API methods, the module also controls *Export a Survey Access Code*, *Export Field Attachments* (files attached to descriptive fields), and *Export Project Migration Data* (used by REDCap's Project Migration Tool when moving a project out of this server).

**Upgrading from 2.1.x or earlier:** those three methods used to be always allowed. They are now denied for every user unless you allow them in the default rights or for individual users. In particular, the REDCap Mobile App needs *Export Field Attachments* to download descriptive-field attachments, and moving a project with the Project Migration Tool needs *Export Project Migration Data* (plus the other export methods the tool uses) for the user doing the migration.

**Fixed framework issue:** older versions of the External Module Framework skipped **all** module hooks for any request whose URL contained `disable-external-module-hooks`, including API requests, so an API user could bypass this module that way. The framework now honors that flag only on its own request to disable a crashed module (framework commit `ae256930`). Servers running a framework without that change are still affected.

**Known limitation:** API user rights are stored as module project settings. The module rejects changes to them made through the module configuration dialog's save, but some other framework features available to project users with Design rights change or remove a module's project settings without letting the module check them (for example *Import settings*). A user with Design rights could use them to reset users to the default rights or to alter stored rights. Only give Design rights to users you would also trust with API user rights, until the framework validates these changes.

## Configuration

### Default Rights

There is both a system-level and project-level configuration for the set of API User Rights that will be applied to users in a project by default. The base level default is to disallow any access to the API by default. However, this can be changed by selecting the API methods that should be allowed by default.

There is a corresponding project-level configuration that allows you to override the system-level default. This lets individual projects define the set of API methods they want to allow by default. Only users with User Rights permission in the project who are not assigned to a Data Access Group (and administrators) can change the project-level default, because it applies to every user in the project.

Defaults apply to every user who has not been given specific API rights on the `API User Rights` page, and to API methods that did not exist when a user's rights were last saved. Changing a default therefore immediately affects those users.


## Changelog

See the Releases page for full descriptions of changes.

| Version | Release Date | Description                                                        |
| ------- | ------------ | ------------------------------------------------------------------ |
| 2.2.0   | Unreleased   | Compatibility with current REDCap and External Module Framework versions; security fixes. See below. |
| 2.1.0   | 2024-10-18   | Support for new Randomization api method. Add translation ability. |
| 2.0.0   | 2023-12-13   | Breaking change in how rights are represented internally.          |
| 1.2.0   | 2023-12-11   | History snapshots, New default rights configuration, and Bug fix   |
| 1.1.1   | 2023-12-09   | Bug fix                                                            |
| 1.1.0   | 2023-12-07   | Added ability to import/export CSV files                           |
| 1.0.4   | 2023-12-04   | Bug fix and aesthetic changes to the editor                        |
| 1.0.3   | 2023-10-17   | Bug fix and aesthetic changes to the editor                        |
| 1.0.2   | 2023-10-16   | Added filter bar to API User Rights editor                         |
| 1.0.0   | 2023-10-12   | Initial release                                                    |


### 2.2.0 (unreleased)

* Denied API requests are rejected through REDCap's documented mechanism, so the error comes back in the requested format, and any error while checking a request now blocks it instead of letting it through (previously, adding `?NOAUTH` to the API URL bypassed the module).
* New REDCap API method *Export a Survey Access Code* is now controlled (it was previously always allowed). *Export Field Attachments* and *Export Project Migration Data* are also controlled, and unrecognized API methods are rejected. **These three methods are denied by default after upgrading** (see *Upgrading from 2.1.x or earlier* above).
* The REDCap Mobile App's file upload is no longer rejected for users allowed to import files.
* Default rights apply to new API methods for users with saved rights, and are no longer copied into each user's settings when rights are viewed or used.
* Fixed the default-rights configuration, which could no longer be saved on current framework versions.
* Fixed the project page, CSV import and snapshots failing when the project has a user without a REDCap account.
* Fixed CSV import of files with Windows (CRLF) line endings, a byte order mark, blank lines, or usernames in a different case. Columns that are left out keep users' current rights.
* Fixed CSV export and snapshot download in all current browsers, and compatibility with the DataTables and SweetAlert2 versions included in REDCap. Snapshot downloads contain only the methods the snapshot recorded, and snapshots from versions before 2.0.0 download correctly.
* Administrators can now use the API User Rights page in projects where they are not users with User Rights.
* Users assigned to a Data Access Group can only see and manage users (and snapshots taken by users) in their group, and cannot change the project-level default rights.
* API user rights can no longer be changed through the module configuration dialog by users without User Rights permission (see *Known limitation* for other framework features).
* The *Delete Arms* permission was labeled *Import Arms*.
* Minimum REDCap version is now 14.1.5.
