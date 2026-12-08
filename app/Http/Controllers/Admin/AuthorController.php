<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\AuthorResource;
use App\Models\Author;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class AuthorController extends Controller
{
    public function getAuthors(Request $request)
    {
        $validator = Validator::make($request->all(), [
            "keywords" => "nullable|string",
            "page" => "required|numeric",
            "size" => "required|numeric",
        ]);

        if ($validator->fails()) {
            return response()->json([
                "message" => str_replace(".", "", implode(", ", $validator->messages()->all())),
                'errors' => $validator->errors()
            ], 400);
        } else {
            // Prepare Data
            $authors = Author::query();

            // Check If Search Parameters Been Provided
            if ($request->query('keywords')) {
                $authors = $authors->where('full_name', 'like', "%{$request->query('keywords')}%");
            }

            // Sort By Name
            $authors = $authors->orderBy('full_name');

            // Return Response
            return response()->json([
                'authors' => AuthorResource::collection($authors->paginate($request->input('size')))->resource,
            ]);
        }
    }

    public function getAuthor($author_id)
    {
        // Fetch Data
        $author = Author::find($author_id);

        if ($author) {
            // Return Response
            return response()->json([
                'author' => new AuthorResource($author),
            ]);
        } else {
            // Return 404
            return response()->json([
                "message" => "Author Not Been Found",
            ], 404);
        }
    }

    public function saveAuthor(Request $request, $author_id = null)
    {
        $validator = Validator::make($request->all(), [
            "profilePicture" => "nullable|image|mimes:jpg,png,jpeg|max:8192",
            "fullName" => "required|string",
            "designation" => "required|string",
            "description" => "required|string",
            "linkedinUrl" => "required|url",
        ]);

        if ($validator->fails()) {
            return response()->json([
                "message" => str_replace(".", "", implode(", ", $validator->messages()->all())),
                'errors' => $validator->errors()
            ], 400);
        } else {
            DB::beginTransaction();
            $oldProfilePicture = $profilePicture = null;
            try {
                // Check Whether To Create Or Update
                if ($author_id) {
                    $author = Author::find($author_id);
                } else {
                    $author = new Author();
                }

                if ($author) {
                    // Prepare Data
                    $author->full_name = $request->input('fullName');
                    $author->designation = $request->input('designation');
                    $author->description = $request->input('description');
                    $author->linkedin_url = $request->input('linkedinUrl');
                    $author->description = $request->input('description');
                    $author->is_active = true;

                    // Upload Profile Picture If Exists
                    if ($request->file('profilePicture')) {
                        $oldProfilePicture = $author->profile_picture;
                        $profilePicture = Storage::disk('s3')->put('authors/profile-picture', $request->file('profilePicture'), 'public');
                        $author->profile_picture = $profilePicture;
                    }

                    // Save To DB
                    $author->save();

                    // Commit To DB
                    DB::commit();

                    // Delete Old Images
                    if (isset($oldProfilePicture) && Storage::disk('s3')->exists($oldProfilePicture)) {
                        Storage::disk('s3')->delete($oldProfilePicture);
                    }

                    // Return Success Response
                    return response()->json([
                        'message' => "Author " . ($author_id ? 'Updated' : 'Saved') . " Successfully",
                    ], ($author_id ? 200 : 201));
                } else {
                    return response()->json([
                        "message" => "Author Not Been Found",
                    ], 404);
                }
            } catch (Exception $exception) {
                // Delete Newly Uploaded Images
                if (isset($profilePicture) && Storage::disk('s3')->exists($profilePicture)) {
                    Storage::disk('s3')->delete($profilePicture);
                }
                // Roll Back DB
                DB::rollBack();
                // Return Response
                return response()->json([
                    'message' => "Unable To Save Author",
                    "errors" => $exception->getMessage()
                ], 500);
            }
        }
    }

    public function deleteAuthor($author_id)
    {
        // Fetch Data
        $author = Author::find($author_id);

        if ($author) {
            // Delete The Author
            $author->delete();
            // Return Response
            return response()->json([
                'message' => 'Author Deleted Successfully'
            ]);
        } else {
            // Return 404
            return response()->json([
                "message" => "Author Not Been Found",
            ], 404);
        }
    }
}
