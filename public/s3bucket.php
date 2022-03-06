<?php

die("TEST ONLY");

//$connector = PhpConsole\Connector::getInstance();
require __DIR__ . '/../vendor/autoload.php';

//use Aws\S3\S3Client;
//
//$client = S3Client::factory();
//// Create a service builder using a configuration file
//$aws = \Aws::factory('/path/to/my_config.json');
//
//// Get the client from the builder by namespace
//$client = $aws->get('S3');

//use Aws\Common\Aws;
//
//// Create a service builder using a configuration file
//$aws = Aws::factory('/path/to/my_config.json');
//
//// Get the client from the builder by namespace
//$client = $aws->get('S3');


use Aws\S3\S3Client;
use Aws\Exception\AwsException;
use Aws\Exception\MultipartUploadException;
use Aws\S3\ObjectUploader;
use Aws\S3\MultipartUploader;

$s3Client = new S3Client([
    'region' => getenv('AWS_REGION'),
    'version' => '2006-03-01'
]);

/*
{
  "Version": "2012-10-17",
  "Statement": [
    {
      "Sid": "id-1",
      "Effect": "Allow",
      "Principal": {
        "AWS": "arn:aws:iam::123456789012:root"
      },
      "Action": [
        "s3:PutObject",
        "s3:PutObjectAcl"
      ],
      "Resource": [
        "arn:aws:s3:::acl3/*"
      ]
    }
  ]
}



{
  "Version": "2012-10-17",
  "Statement": [
    {
      "Sid": "PublicRead",
      "Effect": "Allow",
      "Principal": {
        "AWS": "arn:aws:iam::077434267997:user/smileagile-statics"
      },
      "Action": [
        "s3:PutObject",
        "s3:PutObjectAcl"
      ],
      "Resource": [
        "arn:aws:s3:::acl3/*"
      ]
    }
  ]
}
 */


//$result = $s3Client->putBucketPolicy([
//    'Bucket' => 'smileagile-statics-prod', // REQUIRED
////    'ConfirmRemoveSelfBucketAccess' => false,
////    'ContentMD5' => '<string>',
////    'ExpectedBucketOwner' => '<string>',
//    'Policy' => '{
//  "Version": "2012-10-17",
//  "Statement": [
//    {
//      "Sid": "PublicRead",
//      "Effect": "Allow",
//      "Principal": {
//        "AWS": "arn:aws:iam::077434267997:user/smileagile-statics"
//      },
//      "Action": [
//        "s3:PutObject",
//        "s3:PutObjectAcl"
//      ],
//      "Resource": [
//        "arn:aws:s3:::acl3/*"
//      ]
//    }
//  ]
//}', // REQUIRED
//]);
//
//
//exit();

//try {
//    $result = $s3Client->createBucket([
//        'Bucket' => 'smileagile-statics',
//    ]);
//    return 'The bucket\'s location is: ' .
//        $result['Location'] . '. ' .
//        'The bucket\'s effective URI is: ' .
//        $result['@metadata']['effectiveUri'];
//} catch (AwsException $e) {
//    return 'Error: ' . $e->getAwsErrorMessage();
//}






//Listing all S3 Bucket
//$buckets = $s3Client->listBuckets();
//foreach ($buckets['Buckets'] as $bucket) {
////    echo $bucket['Name'] . "\n";
//    print_r($bucket);
//}
//
//
//exit();

// AWS_S3_BUCKET=smileagile-statics






/*
{
	"Version": "2012-10-17",
	"Statement": [
		{
			"Sid": "PublicRead",
			"Effect": "Allow",
			"Principal": "*",
			"Action": [
				"s3:GetObject",
				"s3:GetObjectVersion"
			],
			"Resource": [
				"arn:aws:s3:::smileagile-statics/teams/*"
			]
		}
	]
}


{
	"Version": "2012-10-17",
	"Statement": [
		{
			"Sid": "PublicRead",
			"Principal": "*",
			"Effect": "Allow",
			"Action": [
				"s3:GetObject",
				"s3:GetObjectVersion"
			],
			"Resource": [
				"arn:aws:s3:::smileagile-statics/*"
			]
		}
	]
}





{
	"Version": "2012-10-17",
	"Statement": [
		{
			"Sid": "PublicRead",
			"Effect": "Allow",
			"Principal": {
				"AWS": "arn:aws:iam::077434267997:user/smileagile-statics"
			},
			"Action": [
				"s3:PutObject",
				"s3:PutObjectAcl"
			],
			"Resource": "arn:aws:s3:::smileagile-statics-prod/*"
		}
	]
}
 */

$result = $s3Client->getObject(array(
    'Bucket' => 'smileagile-statics-prod',
    'Key'    => 'images/teams/99lb.jpg'
));

// The 'Body' value of the result is an EntityBody object
//echo get_class($result['Body']) . "\n";
// > Guzzle\Http\EntityBody

// The 'Body' value can be cast to a string
header('Content-type: image/jpeg');
echo $result['Body'];



exit();


$source = fopen('images/teams/99lb.jpg', 'rb');

$uploader = new ObjectUploader(
    $s3Client,
    'smileagile-statics-prod',
    'images/teams/99lb.jpg',
    $source
//    'public-read' // 400: The bucket does not allow ACLs
);

do {
    try {
        $result = $uploader->upload();
        if ($result["@metadata"]["statusCode"] == '200') {
            print('<p>File successfully uploaded to ' . $result["ObjectURL"] . '.</p>');
        }
        print($result);
    } catch (MultipartUploadException $e) {
        rewind($source);
        $uploader = new MultipartUploader($s3Client, $source, [
            'state' => $e->getState(),
        ]);
    }
} while (!isset($result));
